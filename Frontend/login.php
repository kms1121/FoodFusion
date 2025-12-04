<!-- /frontend/login.html -->
<!DOCTYPE html>
<html>
<head><title>Login - FoodFusion</title></head>
<body>
  <h2>User Login</h2>
  <form method="POST" action="../backend/login.php">
    <label>Email:</label>
    <input type="email" name="email" required><br><br>

    <label>Password:</label>
    <input type="password" name="password" required><br><br>

    <button type="submit">Login</button>
  </form>
</body>
</html>
