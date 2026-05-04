<?php
session_start();
include("DBConn.php");

$error = "";
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    if ($username === "" || $password === "") {
        $error = "Please fill in all fields.";
    } else {

        $password_hash = md5($password);

        $stmt = $conn->prepare("
            SELECT user_id, full_name, username, email, status
            FROM tblUser
            WHERE username = ? AND password_hash = ?
            LIMIT 1
        ");

        $stmt->bind_param("ss", $username, $password_hash);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {

            if ($user["status"] === "pending") {
                $error = "Account pending admin approval.";
            } elseif ($user["status"] === "blocked") {
                $error = "Your account is blocked.";
            } else {

                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["user_id"];
                $_SESSION["full_name"] = $user["full_name"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["status"] = $user["status"];

                header("Location: dashboard.php");
                exit();
            }

        } else {
            $error = "Invalid username or password.";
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
<title>Login</title>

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

input{
    background: rgba(255,255,255,0.05);
    outline:none;
}

input:focus{
    border:1px solid rgba(99,102,241,0.5);
}

.accent{
    color:#6366f1;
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
        <p class="text-gray-400 text-sm mt-1">Welcome back</p>
    </div>

    <!-- CARD -->
    <div class="glass rounded-xl p-6 space-y-4">

        <!-- ERROR -->
        <?php if ($error): ?>
        <div class="bg-red-500/10 border border-red-500/30 text-red-300 p-3 rounded text-sm text-center">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-3">

            <input type="text"
                   name="username"
                   placeholder="Username"
                   value="<?php echo htmlspecialchars($username); ?>"
                   class="w-full p-3 rounded">

            <div class="relative">
                <input id="password"
                       type="password"
                       name="password"
                       placeholder="Password"
                       class="w-full p-3 rounded">

                <button type="button"
                        onclick="togglePassword()"
                        class="absolute right-3 top-3 text-xs text-gray-300">
                    Show
                </button>
            </div>

            <button class="w-full py-3 rounded font-semibold text-black"
                    style="background: linear-gradient(90deg,#6366f1,#22d3ee);">
                Sign In
            </button>

        </form>

        <!-- FOOTER -->
        <div class="text-center text-sm space-y-2">

            <p class="text-gray-400">
                No account?
                <a href="registration.php" class="text-indigo-400 hover:text-indigo-300">
                    Register
                </a>
            </p>

            <a href="admin_login.php"
               class="block border border-white/10 hover:border-indigo-500 py-3 rounded">
                Admin Login
            </a>

        </div>

    </div>
</div>

<script>
function togglePassword(){
    const p = document.getElementById("password");
    p.type = p.type === "password" ? "text" : "password";
}
</script>

</body>
</html>