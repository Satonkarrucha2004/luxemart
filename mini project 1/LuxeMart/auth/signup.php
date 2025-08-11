<?php
// auth/signup.php
require_once '../config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['signup-name']);
    $email = trim($_POST['signup-email']);
    $password = trim($_POST['signup-password']);

    // Basic validation
    if (empty($name) || empty($email) || empty($password)) {
        die("Please fill all required fields.");
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Invalid email format.");
    }

    // Hash the password for security
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Prepare an insert statement
    $sql = "INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)";

    if ($stmt = $mysqli->prepare($sql)) {
        // Bind variables to the prepared statement as parameters
        $stmt->bind_param("sss", $param_name, $param_email, $param_password_hash);

        // Set parameters
        $param_name = $name;
        $param_email = $email;
        $param_password_hash = $password_hash;

        // Attempt to execute the prepared statement
        if ($stmt->execute()) {
            // Get the new user's ID
            $user_id = $stmt->insert_id;
            
            // Create session for the new user
            $_SESSION["loggedin"] = true;
            $_SESSION["id"] = $user_id;
            $_SESSION["name"] = $name;
            
            // Redirect to home page
            header("location: ../index.php");
        } else {
            // Check for duplicate email
            if ($mysqli->errno === 1062) {
                echo "This email address is already registered.";
            } else {
                echo "Something went wrong. Please try again later.";
            }
        }
        $stmt->close();
    }
    $mysqli->close();
}
?>