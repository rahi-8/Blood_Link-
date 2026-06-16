<?php
$conn = new mysqli("localhost", "root", "", "bloodlink");
if ($conn->connect_error) die("Connection Failed: " . $conn->connect_error);

// ======================= DELETE USER =======================
if(isset($_GET['delete_id']) && isset($_GET['col'])) {
    $delete_id = $conn->real_escape_string($_GET['delete_id']);
    $col = $conn->real_escape_string($_GET['col']);

    // allowed columns
    $allowed_cols = ['id', 'user_id', 'username'];

    if(in_array($col, $allowed_cols)) {
        $conn->query("DELETE FROM users WHERE $col = '$delete_id'");
        $success_message = "User deleted successfully!";
    } else {
        $success_message = "Invalid delete request!";
    }
}

// ======================= FETCH USERS =======================
$result = $conn->query("SELECT * FROM users");
$total_users = $result->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Users - Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="admin.css">
<style>
/* YOUR CSS REMAINED SAME - UNCHANGED */
*{box-sizing:border-box;margin:0;padding:0}
body{
    font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
    background:var(--bg-color);
    color:var(--text-color);
    line-height:1.6;
    transition:.3s;
}
.container{max-width:1400px;margin:0 auto;padding:30px 20px}
.header{
    background:linear-gradient(135deg,var(--primary-color),#b31515);
    color:#fff;padding:30px;text-align:center;border-radius:15px;
    margin-bottom:30px;box-shadow:var(--shadow);
}
.head-1{font-size:clamp(28px,4vw,48px);font-weight:700;margin:0 0 10px}
.header p{font-size:clamp(16px,2vw,20px);opacity:.9}
.alert{
    padding:15px 20px;margin:20px 0;border-radius:8px;text-align:center;
    animation:slideDown .3s;background:var(--card-bg);border:1px solid var(--border-color)
}
.alert-success{background:#d1e7dd;color:#0f5132;border-color:#badbcc}
@keyframes slideDown{from{transform:translateY(-20px);opacity:0}to{transform:translateY(0);opacity:1}}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;margin-bottom:30px}
.stat-card{
    background:var(--card-bg);padding:25px 20px;border-radius:12px;
    box-shadow:var(--shadow);text-align:center;border-left:5px solid var(--primary-color)
}
.stat-card:hover{transform:translateY(-5px);box-shadow:0 8px 25px rgba(0,0,0,.15)}
.stat-card h3{margin:0;color:var(--primary-color);font-size:clamp(24px,3vw,32px)}
.stat-card p{margin:8px 0 0;color:var(--text-color);font-size:14px}
.table-container{
    background:var(--card-bg);border-radius:12px;box-shadow:var(--shadow);
    overflow-x:auto;margin-bottom:30px
}
table{width:100%;border-collapse:collapse;min-width:900px}
th,td{padding:15px 20px;border-bottom:1px solid var(--border-color)}
th{
    background:var(--primary-color);color:#fff;font-size:16px;font-weight:600;
    text-align:center
}
tr:nth-child(even){background:var(--bg-color)}
.btn{
    padding:8px 16px;border:none;border-radius:6px;font-size:12px;font-weight:600;
    text-decoration:none;transition:.3s
}
.btn-danger{background:#dc3545;color:#fff}
.btn-danger:hover{background:#c82333;transform:translateY(-2px)}
.empty-state{text-align:center;padding:40px;color:var(--text-color)}
</style>
</head>

<body>

<!-- NAV -->
<nav class="navbar">
    <div class="nav-brand">
        <i class="fas fa-tint" style="color: var(--primary-color); font-size: 24px;"></i>
        <h1>BloodLink Admin</h1>
    </div>
    
    <div class="nav-links">
        <a href="admin.php" class="nav-link">
            <i class="fas fa-home"></i>
            Dashboard
        </a>
        <a href="Admin-requests.php" class="nav-link ">
            <i class="fas fa-inbox"></i>
            Manage Blood Request
        </a>
        <a href="users.php" class="nav-link active">
            <i class="fas fa-users"></i>
            Manage Users
        </a>
        <a href="donors.php" class="nav-link">
            <i class="fas fa-hand-holding-heart"></i>
            Manage Donors
        </a>
        <a href="contact.php" class="nav-link">
            <i class="fas fa-envelope"></i>
            Contact Messages
        </a>
        <button class="theme-toggle" id="themeToggle">
            <i class="fas fa-moon"></i>
        </button>
    </div>
</nav>

<div class="container">

    <div class="header">
        <h1 class="head-1">Manage Users</h1>
        <p>View and manage all registered users</p>
    </div>

    <?php if(isset($success_message)): ?>
        <div class="alert alert-success" id="successAlert">
            <i class="fas fa-check-circle"></i> <?= $success_message ?>
        </div>
    <?php endif; ?>

    <div class="stats">
        <div class="stat-card">
            <h3><?= $total_users ?></h3>
            <p>Total Users</p>
        </div>
    </div>

    <!-- TABLE -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>SL</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>

            <?php if($total_users > 0): ?>
                <?php $sl=1; while($row = $result->fetch_assoc()): ?>

                <?php
                    // detect delete identifier
                    if(isset($row['id'])) {$col="id"; $delete_id=$row['id'];}
                    elseif(isset($row['user_id'])) {$col="user_id"; $delete_id=$row['user_id'];}
                    else {$col="username"; $delete_id=$row['username'];}
                ?>

                <tr>
                    <td style="text-align:center"><strong><?= $sl ?></strong></td>
                    <td><?= htmlspecialchars($row['fullname'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($row['username'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($row['email'] ?? 'N/A') ?></td>

                    <td style="text-align:center">
                        <a href="?delete_id=<?= $delete_id ?>&col=<?= $col ?>"
                           class="btn btn-danger"
                           onclick="return confirm('Delete user <?= $row['username'] ?>?')">
                           <i class="fas fa-trash"></i> Delete
                        </a>
                    </td>
                </tr>

                <?php $sl++; endwhile; ?>

            <?php else: ?>
                <tr><td colspan="5" class="empty-state"><i class="fas fa-users-slash"></i> No Users Found</td></tr>
            <?php endif; ?>

            </tbody>
        </table>
    </div>

</div>

<script>
// Auto-hide delete success message
const successAlert = document.getElementById("successAlert");
if(successAlert){
    setTimeout(()=>{successAlert.style.opacity="0";},3000);
    setTimeout(()=>{successAlert.style.display="none";},3500);
}

// Theme Toggle
const themeToggle=document.getElementById("themeToggle");
const icon=themeToggle.querySelector("i");
const savedTheme=localStorage.getItem("theme")||"light";
document.documentElement.setAttribute("data-theme",savedTheme);
updateIcon(savedTheme);

themeToggle.onclick=()=>{
    const t=document.documentElement.getAttribute("data-theme");
    const newT=t==="light"?"dark":"light";
    document.documentElement.setAttribute("data-theme",newT);
    localStorage.setItem("theme",newT);
    updateIcon(newT);
};

function updateIcon(theme){
    icon.className= theme==="dark" ? "fas fa-sun" : "fas fa-moon";
}
</script>

</body>
</html>
