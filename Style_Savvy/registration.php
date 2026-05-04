<?php
include("DBConn.php");

$error = "";
$success = "";

// Sticky values
$full_name = "";
$username = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"]);
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    if ($full_name === "" || $username === "" || $email === "" || $password === "") {
        $error = "Please fill in all fields.";
    }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    }
    elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    }
    else {

        $stmt = $conn->prepare("SELECT user_id FROM tbluser WHERE username=? OR email=?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Username or email already exists.";
        } else {

            $password_hash = md5($password);

            $insert = $conn->prepare("
                INSERT INTO tbluser (full_name, username, email, password_hash, status)
                VALUES (?, ?, ?, ?, 'pending')
            ");

            $insert->bind_param("ssss", $full_name, $username, $email, $password_hash);

            if ($insert->execute()) {
                $success = "Account created successfully. Await admin approval.";
            } else {
                $error = "Something went wrong.";
            }

            $insert->close();
        }

        $stmt->close();
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register</title>

<script src="https://cdn.tailwindcss.com"></script>

<style>
body{
    background:#0b1220;
    color:#e5e7eb;
    font-family: system-ui;
}

/* glass style (same as upload page) */
.glass{
    background: rgba(255,255,255,0.04);
    border: 1px solid rgba(255,255,255,0.06);
    backdrop-filter: blur(12px);
}

.accent{
    color:#6366f1;
}

.sub{
    color:#22d3ee;
}

input{
    background: rgba(255,255,255,0.05);
    outline:none;
}

input:focus{
    border:1px solid rgba(99,102,241,0.5);
}
</style>
</head>

<body class="min-h-screen flex items-center justify-center p-6">

<div class="w-full max-w-md">

    <!-- HEADER -->
    <div class="text-center mb-6">
        <h1 class="text-2xl font-bold tracking-widest">
            STYLE <span class="accent">SAVVY</span>
        </h1>
        <p class="text-gray-400 text-sm mt-1">Create your account</p>
    </div>

    <!-- CARD -->
    <div class="glass rounded-xl p-6 space-y-4">

        <!-- ERROR -->
        <?php if($error): ?>
        <div class="bg-red-500/10 border border-red-500/30 text-red-300 p-3 rounded text-sm">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>

        <!-- SUCCESS -->
        <?php if($success): ?>
        <div class="bg-green-500/10 border border-green-500/30 text-green-300 p-3 rounded text-sm">
            <?php echo $success; ?>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-3">

            <input type="text" name="full_name"
                placeholder="Full Name"
                value="<?php echo htmlspecialchars($full_name); ?>"
                class="w-full p-3 rounded">

            <input type="email" name="email"
                placeholder="Email"
                value="<?php echo htmlspecialchars($email); ?>"
                class="w-full p-3 rounded">

            <input type="text" name="username"
                placeholder="Username"
                value="<?php echo htmlspecialchars($username); ?>"
                class="w-full p-3 rounded">

            <input type="password" name="password"
                placeholder="Password"
                class="w-full p-3 rounded">

            <input type="password" name="confirm_password"
                placeholder="Confirm Password"
                class="w-full p-3 rounded">

            <button class="w-full py-3 rounded font-semibold text-black"
                    style="background: linear-gradient(90deg,#6366f1,#22d3ee);">
                Register
            </button>

        </form>

        <p class="text-center text-sm text-gray-400">
            Already have an account?
            <a href="login.php" class="text-indigo-400 hover:text-indigo-300">
                Login
            </a>
        </p>

    </div>
</div>

</body>
</html>