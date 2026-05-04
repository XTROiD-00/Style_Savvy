<?php
session_start();
include("DBConn.php");

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = "";
$error = "";

/* UPDATE PROFILE */
if(isset($_POST['update_details'])){
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);

    if(empty($full_name) || empty($email)){
        $error = "All fields are required.";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $error = "Invalid email format.";
    } else {

        $check = $conn->prepare("SELECT user_id FROM tbluser WHERE email=? AND user_id!=?");
        $check->bind_param("si", $email, $user_id);
        $check->execute();
        $check->store_result();

        if($check->num_rows > 0){
            $error = "Email already in use.";
        } else {

            $stmt = $conn->prepare("UPDATE tbluser SET full_name=?, email=? WHERE user_id=?");
            $stmt->bind_param("ssi", $full_name, $email, $user_id);

            if($stmt->execute()){
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;
                $success = "Profile updated successfully.";
            } else {
                $error = "Update failed.";
            }

            $stmt->close();
        }
        $check->close();
    }
}

/* CHANGE PASSWORD (MD5) */
if(isset($_POST['change_password'])){
    $current = trim($_POST['current_password']);
    $new = trim($_POST['new_password']);
    $confirm = trim($_POST['confirm_password']);

    if(empty($current) || empty($new) || empty($confirm)){
        $error = "All password fields are required.";
    } elseif($new !== $confirm){
        $error = "Passwords do not match.";
    } else {

        $stmt = $conn->prepare("SELECT password_hash FROM tbluser WHERE user_id=?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if(md5($current) === $user['password_hash']){

            $new_hash = md5($new);

            $update = $conn->prepare("UPDATE tbluser SET password_hash=? WHERE user_id=?");
            $update->bind_param("si", $new_hash, $user_id);

            if($update->execute()){
                $success = "Password updated successfully.";
            } else {
                $error = "Password update failed.";
            }

            $update->close();
        } else {
            $error = "Current password is incorrect.";
        }

        $stmt->close();
    }
}

/* FETCH USER */
$stmt = $conn->prepare("SELECT full_name, username, email, status FROM tbluser WHERE user_id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$full_name = $user['full_name'];
$username = $user['username'];
$email = $user['email'];
$status = $user['status'];

$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
<title>Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>

<style>
body{
    background:#0b1220;
    color:#e5e7eb;
    font-family: system-ui;
}

/* glass system (same as upload page) */
.glass{
    background: rgba(255,255,255,0.04);
    border: 1px solid rgba(255,255,255,0.06);
    backdrop-filter: blur(12px);
}

.accent{
    color:#6366f1;
}

.btn{
    background: linear-gradient(90deg,#6366f1,#22d3ee);
}

.card{
    transition:0.2s;
}
.card:hover{
    transform: translateY(-3px);
    border-color: rgba(99,102,241,0.4);
}
</style>
</head>

<body class="min-h-screen">

<!-- HEADER -->
<header class="glass flex justify-between items-center px-8 py-5">

    <h1 class="font-bold tracking-widest">
        STYLE <span class="accent">SAVVY</span>
    </h1>

    <div class="flex items-center gap-6 text-sm">

        <a href="upload.php" class="hover:text-white text-gray-300">
            Collections
        </a>

        <span class="opacity-70">
            <?php echo htmlspecialchars($username); ?>
        </span>

        <a href="logout.php" class="text-red-400 hover:text-red-300">
            Logout
        </a>

    </div>
</header>

<div class="max-w-5xl mx-auto p-6 space-y-6">

<!-- SUCCESS -->
<?php if($success): ?>
<div class="glass border border-green-500/30 text-green-300 p-3 rounded">
    <?php echo $success; ?>
</div>
<?php endif; ?>

<!-- ERROR -->
<?php if($error): ?>
<div class="glass border border-red-500/30 text-red-300 p-3 rounded">
    <?php echo $error; ?>
</div>
<?php endif; ?>

<!-- PROFILE CARD -->
<div class="glass p-6 rounded-xl card">
    <h2 class="text-3xl font-bold">
        Welcome back, <?php echo htmlspecialchars($full_name); ?> ✨
    </h2>

    <p class="text-gray-400 mt-1">
        Manage your account & security
    </p>

    <div class="grid md:grid-cols-3 gap-4 mt-6 text-sm">
        <div class="bg-white/5 p-3 rounded">
            Username: <b><?php echo htmlspecialchars($username); ?></b>
        </div>

        <div class="bg-white/5 p-3 rounded">
            Email: <b><?php echo htmlspecialchars($email); ?></b>
        </div>

        <div class="bg-white/5 p-3 rounded">
            Status: <b class="text-green-400"><?php echo htmlspecialchars($status); ?></b>
        </div>
    </div>
</div>

<!-- UPDATE PROFILE -->
<div class="glass p-6 rounded-xl card">
    <h3 class="text-lg font-semibold mb-3">Update Profile</h3>

    <form method="POST" class="space-y-3">

        <input type="text" name="full_name"
            value="<?php echo htmlspecialchars($full_name); ?>"
            class="w-full p-3 rounded bg-white/5 outline-none">

        <input type="email" name="email"
            value="<?php echo htmlspecialchars($email); ?>"
            class="w-full p-3 rounded bg-white/5 outline-none">

        <button name="update_details"
            class="btn text-black px-5 py-2 rounded font-semibold">
            Save Changes
        </button>

    </form>
</div>

<!-- PASSWORD -->
<div class="glass p-6 rounded-xl card">
    <h3 class="text-lg font-semibold mb-3">Security</h3>

    <form method="POST" class="space-y-3">

        <input type="password" name="current_password"
            placeholder="Current Password"
            class="w-full p-3 rounded bg-white/5">

        <input type="password" name="new_password"
            placeholder="New Password"
            class="w-full p-3 rounded bg-white/5">

        <input type="password" name="confirm_password"
            placeholder="Confirm Password"
            class="w-full p-3 rounded bg-white/5">

        <button name="change_password"
            class="btn text-black px-5 py-2 rounded font-semibold">
            Update Password
        </button>

    </form>
</div>

</div>

</body>
</html>

<?php mysqli_close($conn); ?>