<html>
<head>
	<title>BELPEGHOR CAR</title>
</head>
<body>
	<style type="text/css"> 
	*,
	*::before,
	*::after {
		box-sizing: border-box;
	}
	body
	{
		padding: 0;
		margin: 0;
		font-family: sans-serif;
       background-image: url("bg.jpg");
	   background-position: absolute;
	   background-size:cover;
	   font-family: "Ubuntu", sans-serif;
	}

	a {
		text-decoration: none;
	}
	button{
		border: 0;
		outline: none;
		font-family: inherit;
		font-size: inherit;
		cursor: pointer;
	}

	.navbar {
		height: 83px;
		background-color: #1a1a1a;
		padding: 20px 40px;
		display: flex;
		justify-content:space-between;
		align-items: center;
	}

	.navbar .logo i {
		color: #0aa5ff;
		font-size: 22px;
	}
	.navbar .logo a {
		font-size: 24px;
		font-weight: 700;
		color: white;
		margin-left: 12px;
	}
	.menu {
		display: flex;
		align-items: center;
		gap: 32px;
	}
	.menu-links {
		display: flex;
		gap: 24px;
		border-right: 1px solid #999999;
		padding-inline: 24px;
	}
	.menu-links a {
		font-weight: 500;
		color: #999999;
		padding: 8px 16px;
	}
	.menu-links a:hover {
		color: white;
	}
	.Log-out{
		font-weight: 500;
		padding: 12px 22px;
		background-color: transparent;
		color: #999999;
		border-radius: 10px;
		border: 2px solid #0aa5ff;
		transition: 0.2s;
	}
	.Log-out:hover{
		background-color: #0aa5ff;
		color: white;
	}
	.menu-btn {
		font-size: 32px;
		color: white;
		display: none;
		cursor: pointer;
	}
	@media (max-width: 53rem) {
		.menu {
			display: none;
		}
		.menu-btn {
			display: block;
		}
	}

	
	
	h1{
		font-size: 55px;
		color: #93deff;
		font-family: "Raleway Thin", sans-serif;
		letter-spacing: 2px;
      	padding-bottom: 23px;
      	padding-top: 13px;
      	text-align: center;
	}
	h2{
		font-size: 35px;
		color: white;
		font-family: "Raleway Thin", sans-serif;
		letter-spacing: 2px;
      	padding-bottom: 23px;
      	padding-top: 13px;
      	text-align: center;
	}
	</style>

	<nav class="navbar">
		<div class="Logo">
			<i class= "fa-solid fa-font-awesome"></i>
			<a href="#">BELPEGHOR CARS</a>
		</div>
		<div class="menu">
			<div class="menu-links">
				<a href="index.php">Home</a>
				<a href="master.php">Master</a>
				<a href="transaksi.php">Transaksi</a>
				<a href="data.php">Data</a>
		</div>
		<a href="logout.php"><button class="Log-out">Log-Out</button></a>
		</div>
		<div class="menu-btn">
			<i class="fa-solid fa-bars"></i>
</div>
</nav>


<br/>

<center>
	<h1>BELPEGHOR'S CARS</h1>
	<h2>Spirit Of Peformance</h2>
</center>
<br>
    <br>
    <br>
    <br>
    <br>
</body>
</html>