<?php
session_start();
include("DBConn.php");

$error = "";
$admin_username = "";

// HANDLE LOGIN
if($_SERVER["REQUEST_METHOD"] == "POST"){

    $admin_username = trim($_POST["admin_username"]);
    $admin_password = trim($_POST["admin_password"]);

    // GET ADMIN BY USERNAME
    $sql = "SELECT * FROM tbladmin WHERE admin_name='$admin_username'";
    $result = mysqli_query($conn, $sql);

    if(mysqli_num_rows($result) == 1){

        $admin = mysqli_fetch_assoc($result);

        // VERIFY PASSWORD (IMPORTANT)
        if(password_verify($admin_password, $admin['admin_password_hash'])){

            $_SESSION['admin_id'] = $admin['admin_id'];
            $_SESSION['admin_name'] = $admin['admin_name'];

            header("Location: admin_products.php");
            exit();

        } else {
            $error = "Wrong password!";
        }

    } else {
        $error = "Admin not found!";
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin Login</title>
<script src="https://cdn.tailwindcss.com"></script>

<style>
body{
    background: radial-gradient(circle at top, #0f172a, #020617, #000);
    font-family: system-ui;
    overflow: hidden;
}

/* glow */
.glow{
    position:absolute;
    width:450px;
    height:450px;
    filter:blur(120px);
    opacity:0.25;
    z-index:0;
}
.g1{ background:#3b82f6; top:-120px; left:-120px; }
.g2{ background:#a855f7; bottom:-120px; right:-120px; }

.card{
    background: rgba(255,255,255,0.06);
    backdrop-filter: blur(25px);
    border: 1px solid rgba(255,255,255,0.1);
    box-shadow: 0 25px 80px rgba(0,0,0,0.7);
}

input{
    background: rgba(255,255,255,0.05);
}

input:focus{
    outline:none;
    transform: scale(1.02);
    transition: 0.2s;
}
</style>
</head>

<body class="text-white flex items-center justify-center min-h-screen">

<!-- glow background -->
<div class="glow g1"></div>
<div class="glow g2"></div>

<!-- CARD -->
<div class="card w-full max-w-md rounded-2xl p-8 space-y-6 relative z-10">

    <!-- HEADER -->
    <div class="text-center">
        <h1 class="text-3xl font-bold tracking-widest">
            STYLE <span class="text-indigo-400">SAVVY</span>
        </h1>
        <p class="text-gray-400 text-sm mt-1">Admin Access Portal</p>
    </div>

    <!-- ERROR -->
    <?php if($error): ?>
        <div class="bg-red-500/10 border border-red-500/30 text-red-400 text-sm px-4 py-3 rounded-lg text-center">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <!-- FORM -->
    <form method="POST" class="space-y-5">

        <input type="text"
               name="admin_username"
               placeholder="Admin Username"
               value="<?php echo htmlspecialchars($admin_username); ?>"
               required
               class="w-full px-4 py-3 rounded-lg focus:ring-2 focus:ring-indigo-400">

        <input type="password"
               name="admin_password"
               placeholder="Password"
               required
               class="w-full px-4 py-3 rounded-lg focus:ring-2 focus:ring-indigo-400">

        <button type="submit"
        class="w-full bg-gradient-to-r from-indigo-500 to-purple-500 py-3 rounded-lg font-semibold active:scale-95 transition">
            Login
        </button>

    </form>

    <!-- FOOTER -->
    <div class="text-center text-sm text-gray-400">
        <a href="login.php" class="hover:text-white">← Back to User Login</a>
    </div>

</div>

</body>
</html>