<?php
session_start();
include("DBConn.php");

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$success = "";
$error = "";

/* DELETE */
if(isset($_GET['delete'])){
    $id = (int)$_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM tblclothes WHERE clothes_id=?");
    $stmt->bind_param("i",$id);

    if($stmt->execute()){
        $success = "Product removed.";
    } else {
        $error = "Delete failed.";
    }

    $stmt->close();
}

/* ADD */
if(isset($_POST['add_product'])){

    $name = $_POST['name'];
    $category = $_POST['category'];
    $size = $_POST['size'];
    $color = $_POST['color'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $desc = $_POST['description'];

    $image = "https://via.placeholder.com/500";

    if(isset($_FILES['image']) && $_FILES['image']['error']==0){
        $folder = "uploads/";
        if(!is_dir($folder)) mkdir($folder);

        $image = $folder.time().$_FILES['image']['name'];
        move_uploaded_file($_FILES['image']['tmp_name'],$image);
    }

    $stmt = $conn->prepare("
        INSERT INTO tblclothes
        (clothes_name, category, size, color, price, stock_quantity, description, image_path)
        VALUES (?,?,?,?,?,?,?,?)
    ");

    $stmt->bind_param("ssssdisi",
        $name,$category,$size,$color,$price,$stock,$desc,$image
    );

    if($stmt->execute()){
        $success = "Product added.";
    } else {
        $error = "Add failed.";
    }

    $stmt->close();
}

/* UPDATE */
if(isset($_POST['update_product'])){
    $id = $_POST['id'];
    $name = $_POST['name'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];

    $stmt = $conn->prepare("
        UPDATE tblclothes
        SET clothes_name=?, price=?, stock_quantity=?
        WHERE clothes_id=?
    ");

    $stmt->bind_param("sdii",$name,$price,$stock,$id);

    if($stmt->execute()){
        $success = "Updated.";
    }

    $stmt->close();
}

/* SEARCH */
$search = $_GET['search'] ?? "";

$stmt = $conn->prepare("SELECT * FROM tblclothes WHERE clothes_name LIKE ? ORDER BY date_added DESC");
$like = "%$search%";
$stmt->bind_param("s",$like);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<title>StyleSavvy Admin</title>
<script src="https://cdn.tailwindcss.com"></script>

<style>
body{
    background:#0b1220;
    color:#e5e7eb;
    font-family: system-ui;
}

.glass{
    background: rgba(255,255,255,0.04);
    border: 1px solid rgba(255,255,255,0.06);
    backdrop-filter: blur(12px);
}

.card{
    transition:0.25s ease;
}
.card:hover{
    transform: translateY(-5px);
    border-color: rgba(99,102,241,0.5);
}

.accent{
    color:#6366f1;
}

.sub{
    color:#22d3ee;
}

.btn{
    background: linear-gradient(90deg,#6366f1,#22d3ee);
}
</style>

</head>

<body>

<!-- TOP BAR -->
<header class="glass flex justify-between items-center px-8 py-5">
    <h1 class="font-bold tracking-widest">
        STYLE <span class="accent">SAVVY</span>
    </h1>

    <div class="flex gap-6 text-sm">
        <a href="dashboard.php" class="hover:text-white text-gray-300">Dashboard</a>
        <a href="upload.php" class="hover:text-white text-gray-300">Uploads</a>
        <a href="logout.php" class="text-red-400">Logout</a>
    </div>
</header>

<div class="max-w-6xl mx-auto p-6">

<!-- ALERTS -->
<?php if($success): ?>
<div class="glass border border-green-500/30 text-green-300 p-3 rounded mb-4">
    <?php echo $success; ?>
</div>
<?php endif; ?>

<?php if($error): ?>
<div class="glass border border-red-500/30 text-red-300 p-3 rounded mb-4">
    <?php echo $error; ?>
</div>
<?php endif; ?>

<!-- SEARCH -->
<form class="flex gap-3 mb-6">
    <input name="search"
           value="<?php echo $search; ?>"
           placeholder="Search products..."
           class="w-full p-3 rounded bg-white/5 border border-white/10 outline-none">

    <button class="btn px-6 rounded text-black font-semibold">
        Search
    </button>
</form>

<!-- ADD PRODUCT -->
<div class="glass p-6 rounded-xl mb-8">
<h2 class="text-lg font-semibold mb-4">Add Product</h2>

<form method="POST" enctype="multipart/form-data"
      class="grid grid-cols-2 gap-3">

    <input name="name" placeholder="Name" class="p-3 rounded bg-white/5">
    <input name="category" placeholder="Category" class="p-3 rounded bg-white/5">

    <input name="size" placeholder="Size" class="p-3 rounded bg-white/5">
    <input name="color" placeholder="Color" class="p-3 rounded bg-white/5">

    <input type="number" name="price" placeholder="Price" class="p-3 rounded bg-white/5">
    <input type="number" name="stock" placeholder="Stock" class="p-3 rounded bg-white/5">

    <input type="file" name="image" class="col-span-2">

    <textarea name="description"
              placeholder="Description"
              class="col-span-2 p-3 rounded bg-white/5"></textarea>

    <button name="add_product"
            class="col-span-2 btn py-3 rounded font-semibold text-black">
        Add Product
    </button>
</form>
</div>

<!-- PRODUCTS -->
<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6">

<?php while($row = $result->fetch_assoc()): ?>

<div class="card glass rounded-xl overflow-hidden border border-white/10">

    <img src="<?php echo $row['image_path']; ?>"
         class="h-56 w-full object-cover">

    <div class="p-4 space-y-2">

    <?php if(isset($_GET['edit']) && $_GET['edit']==$row['clothes_id']): ?>

        <form method="POST" class="space-y-2">
            <input type="hidden" name="id" value="<?php echo $row['clothes_id']; ?>">

            <input name="name" value="<?php echo $row['clothes_name']; ?>"
                   class="w-full p-2 bg-white/5 rounded">

            <input name="price" value="<?php echo $row['price']; ?>"
                   class="w-full p-2 bg-white/5 rounded">

            <input name="stock" value="<?php echo $row['stock_quantity']; ?>"
                   class="w-full p-2 bg-white/5 rounded">

            <button name="update_product"
                    class="btn w-full py-2 rounded text-black font-semibold">
                Save
            </button>
        </form>

    <?php else: ?>

        <h3 class="font-semibold text-lg">
            <?php echo $row['clothes_name']; ?>
        </h3>

        <p class="text-sm text-gray-400">
            <?php echo $row['category']; ?>
        </p>

        <div class="flex justify-between items-center mt-2">
            <span class="sub font-bold">
                $<?php echo $row['price']; ?>
            </span>

            <span class="text-xs text-gray-500">
                Stock: <?php echo $row['stock_quantity']; ?>
            </span>
        </div>

        <div class="flex justify-between mt-3 text-sm">
            <a href="?edit=<?php echo $row['clothes_id']; ?>"
               class="text-indigo-400 hover:text-indigo-300">
                Edit
            </a>

            <a href="?delete=<?php echo $row['clothes_id']; ?>"
               class="text-red-400 hover:text-red-300"
               onclick="return confirm('Delete product?')">
                Delete
            </a>
        </div>

    <?php endif; ?>

    </div>
</div>

<?php endwhile; ?>

</div>

</div>

</body>
</html>

<?php mysqli_close($conn); ?>