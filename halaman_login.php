<html>
<head>
  <title>Login</title>
  <style type="text/css">
    body{
       background-image: url("bg.jpg");
	   background-position: absolute;
	   background-size:cover;
       background-repeat: no-repeat;
       background-color: ;
    }
    
  #container {
    width: 300px;
    margin: 0 auto;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 1px 2px 8px rgba(0, 0, 0, 0.65);
    height: 410px;
    margin: 6rem auto 8.1rem auto;
    border: 1px solid #616571;
    border-radius: 5px;
    background-color: #1a1a1a;
  }
  
  #card-content {
      padding: 12px 44px;
}
#card-title {
      font-family: "Raleway Thin", sans-serif;
      letter-spacing: 4px;
      padding-bottom: 23px;
      padding-top: 13px;
      text-align: center;
      color: #f7f7f7;
}
.underline-title {
      background: -webkit-linear-gradient(right, #a6f77b, #2ec06f);
      height: 2px;
      margin: -1.1rem auto 0 auto;
      width: 89px;
}
  
  .form-group {
    margin-bottom: 10px;
    color: #f7f7f7;
    font-family: "Raleway", sans-serif;
  }
  
  label {
    display: block;
    margin-bottom: 5px;
    text-align: center;
  }
  
  input[type="text"],
  input[type="password"] {
    width: 100%;
    padding: 5px;
    border: 1px solid #ccc;
    border-radius: 3px;
  }
  
  button {
    width: 100%;
    padding: 8px;
    background: -webkit-linear-gradient(right, #a6f77b, #2dbd6e);
    border-radius: 21px;
    box-shadow: 0px 1px 8px #24c64f;
    cursor: pointer;
    color: white;
    font-family: "Raleway SemiBold", sans-serif;
    border: none;
    border-radius: 3px;
    cursor: pointer;
    height: 42.3px;
    margin: 0 auto;
    margin-top: 50px;
  }
  
  button:hover {
    background-color: #93DEFF;
  }
  </style>
</head>
<body>
  <div id="container">
    <div id="card-content">
        <div id="card-title">
          <h1>LOG IN</h1>
          <div class="underline-title"></div>
        </div>
      </div>
    <form name="form-login" method="post" action="login.php">
      <div class="form-group">
        <label for="user">Username:</label>
        <input type="text" name="user" required>
      </div>
      <br>
      <div class="form-group">
        <label for="password">Password:</label>
        <input type="password" name="password" required>
      </div>
      <div class="form-group">
        <button type="submit" value="login">Log In</button>
      </div>
    </form>
  </div>
</body>
</html>