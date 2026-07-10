<?php
session_start();

require_once "src/connect.php";

/*
|--------------------------------------------------------------------------
| DELETE OPERATION
|--------------------------------------------------------------------------
*/

if (isset($_GET["delete"])) {

$id = (int) $_GET["delete"];

// Get the user's name before deleting
$stmt = $conn->prepare(
    "SELECT name FROM users WHERE id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();

// Delete the user
$stmt = $conn->prepare(
    "DELETE FROM users WHERE id = ?"
);

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        if (
    isset($_COOKIE["last_username"]) &&
    $user &&
    $_COOKIE["last_username"] === $user["name"]
) {
    setcookie(
        "last_username",
        "",
        time() - 3600,
        "/"
    );
}

$_SESSION["message"] = "User deleted successfully!";
    } else {
        $_SESSION["message"] = "Failed to dele  te user.";
    }

    $stmt->close();

    header("Location: index.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| LOAD USER FOR EDIT
|--------------------------------------------------------------------------
*/

$editing = false;
$editUser = null;

if (isset($_GET["edit"])) {

    $editing = true;

    $id = (int) $_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM users WHERE id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $result = $stmt->get_result();

    $editUser = $result->fetch_assoc();

    $stmt->close();
}

/*
|--------------------------------------------------------------------------
| UPDATE OPERATION
|--------------------------------------------------------------------------
*/

if (isset($_POST["update"])) {

    $id = (int) $_POST["id"];

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);

    $stmt = $conn->prepare(
        "UPDATE users
         SET name = ?, email = ?
         WHERE id = ?"
    );

    $stmt->bind_param(
        "ssi",
        $name,
        $email,
        $id
    );

    if ($stmt->execute()) {

    setcookie(
        "last_username",
        $name,
        time() + (60 * 60 * 24 * 30),
        "/"
    );

    $_SESSION["message"] = "User updated successfully!";

    } else {

        $_SESSION["message"] = "Failed to update user.";

    }

    $stmt->close();

    header("Location: index.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| CREATE OPERATION
|--------------------------------------------------------------------------
*/

if (isset($_POST["submit"])) {

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);

    if ($name === "" || $email === "") {

        $_SESSION["message"] = "All fields are required.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO users (name, email) VALUES (?, ?)"
        );

        $stmt->bind_param("ss", $name, $email);

        if ($stmt->execute()) {
            setcookie(
        "last_username",
        $name,
        time() + (60 * 60 * 24 * 30),
        "/"
    );
        } else {
            $_SESSION["message"] = "Failed to add user.";
        }

        $stmt->close();
    }

    // Prevent duplicate form submission
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>PHP User Registration System</title>

    <link
        rel="stylesheet"
        href="src/styles/index.css">

</head>

<body>

<main class="container">

    <h1>User Registration</h1>

    <?php if (isset($_SESSION["message"])) : ?>

        <div class="message">

            <?= $_SESSION["message"]; ?>

        </div>

        <?php unset($_SESSION["message"]); ?>

    <?php endif; ?>

    <?php if (isset($_COOKIE["last_username"])) : ?>

<p class="welcome-back">
    Welcome back,
    <strong>
        <?= htmlspecialchars($_COOKIE["last_username"]); ?>
    </strong>!
</p>

<?php endif; ?>

    <form method="POST">

    <input
    type="hidden"
    name="id"
    value="<?= $editUser["id"] ?? ""; ?>">

        <div class="form-group">

            <label for="name">Name</label>

            <input
                type="text"
                id="name"
                name="name"
                value="<?= htmlspecialchars(
    $editUser["name"]
    ?? ($_COOKIE["last_username"] ?? "")
); ?>"
                required>

        </div>

        <div class="form-group">

            <label for="email">Email</label>

            <input
    type="email"
    id="email"
    name="email"
    value="<?= htmlspecialchars($editUser["email"] ?? ""); ?>"
    required>

        </div>

        <?php if ($editing) : ?>

<button
    type="submit"
    name="update">

    Update User

</button>

<?php else : ?>

<button
    type="submit"
    name="submit">

    Register

</button>

<?php endif; ?>

    </form>

    <hr>

    <h2>Registered Users</h2>

    <section class="users">

<?php

$result = $conn->query(
    "SELECT * FROM users ORDER BY id DESC"
);

if ($result->num_rows > 0) :

    while ($row = $result->fetch_assoc()) :

?>

<article class="user-card">

<h3>
    <?= htmlspecialchars($row["name"]); ?>
</h3>

<p>
    <?= htmlspecialchars($row["email"]); ?>
</p>

<a
    class="edit-btn"
    href="?edit=<?= $row["id"]; ?>">

    Edit

</a>

<a
    class="delete-btn"
    href="?delete=<?= $row["id"]; ?>"
    onclick="return confirm('Delete this user?');">

    Delete

</a>

</article>

<?php

    endwhile;

else :

?>

    <p>No registered users yet.</p>

<?php endif; ?>

</section>

</main>

</body>

</html>
