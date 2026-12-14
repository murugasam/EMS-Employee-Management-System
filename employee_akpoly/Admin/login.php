<?php
include('../inc/topbar.php');

if(isset($_POST['btnlogin']))
{

$username = $_POST['txtusername'];
$password = $_POST['txtpassword'];

$sql = "SELECT * FROM users WHERE username='".$username."' and password = '".$password."'";
$result = mysqli_query($conn,$sql);
$row  = mysqli_fetch_array($result);

 $_SESSION["admin-username"] = $row['username'];

 $count=mysqli_num_rows($result);
 if(isset($_SESSION["admin-username"])) {
{

header("Location: index.php");
}
}
else {
$_SESSION['error']=' Wrong Username and Password';
     }

}
?>

<!DOCTYPE html>
<html lang="en">

<!-- Mirrored from verify.waeconline.org.ng/Individual/Login by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 16 Nov 2023 15:20:35 GMT -->
<!-- Added by HTTrack --><meta http-equiv="content-type" content="text/html;charset=utf-8" /><!-- /Added by HTTrack -->
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EMS|Admin Login</title>
    <link rel="stylesheet" type="text/css" href="../css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="../css/fontawesome-all.min.css">
    <link rel="stylesheet" type="text/css" href="../css/iofrm-style.css">
    <link rel="stylesheet" type="text/css" href="../css/iofrm-theme13.css">
    <link href="../css/auth.css" rel="stylesheet" />
    <link href="../css/singlesided.css" rel="stylesheet" />
    <link rel="icon" type="image/png" sizes="16x16" href="../image/logo.png">

</head>
<body style="height:100vh;overflow-y:auto;" class="d-flex flex-column">
        <div class="form-body">
            <div class="row">

                <div class="form-holder">
                    <div class="aa"></div>
                    <div class="bb"></div>

                    <div class="form-content h-100">
                        <div class="form-items card" style="z-index:100">
                            <img class="logo-size card-img-top w-auto" src="../image/logo.png" height="100" alt="">
                            <div class="card-header d-flex flex-wrap">
                                <a href="../index.html" style="z-index: 3;" class="btn p-2 btn-outline-primary mr-auto d-inline-flex align-items-center">
                                  <i class="fas fa-home fa-2x" title="home"></i>
                                </a>
                                <h2 class="mr-auto">Admin Login</h2>
                                <div class="ml-auto"></div>
                            </div>
                            <div class="card-body">
                            <form method="post" action="">
                                <!-- <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <input type="text" class="form-control" name="txtusername" placeholder="Enter Username">
                                        </div>
                                    </div>
                                </div> -->
                                <div class="input-group mb-3">
                                <input type="text" class="form-control" name="txtusername" placeholder="Enter Username">
                                  <div class="input-group-append">
                                    <div class="input-group-text">
                                      <span class="fas fa-user"></span>
                                    </div>
                                  </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <input type="password" class="form-control" name="txtpassword" placeholder="Enter Password">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                  <div class="col-8">
                                    <div class="icheck-primary">
                                    <input type="checkbox" id="remember">
                                    <label for="remember">
                                    Remember Me
                                    </label>
                                    </div>
                                  </div>
                                </div>
                                <div class="d-flex flex-wrap">
                                    <div class="form-button d-flex flex-wrap">
                                        <button type="submit" name="btnlogin" class="btn btn-primary btn-block">LogIn</button>
                                    </div>
                                </div>
                        </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <script type="text/javascript" src="../js/jquery.min.js"></script>
    <script type="text/javascript" src="../js/popper.min.js"></script>
    <script type="text/javascript" src="../js/bootstrap.min.js"></script>
    <script type="text/javascript" src="../js/main.js"></script>




    <link rel="stylesheet" href="../css/popup_style.css">
<?php if(!empty($_SESSION['success'])) {  ?>
<div class="popup popup--icon -success js_success-popup popup--visible">
  <div class="popup__background"></div>
  <div class="popup__content">
    <h3 class="popup__content__title">
      <strong>Success</strong> 
    </h1>
    <p><?php echo $_SESSION['success']; ?></p>
    <p>
      <button class="button button--success" data-for="js_success-popup">Close</button>
    </p>
  </div>
</div>
<?php unset($_SESSION["success"]);  
} ?>
<?php if(!empty($_SESSION['error'])) {  ?>
<div class="popup popup--icon -error js_error-popup popup--visible">
  <div class="popup__background"></div>
  <div class="popup__content">
    <h3 class="popup__content__title">
      <strong>Error</strong> 
    </h1>
    <p><?php echo $_SESSION['error']; ?></p>
    <p>
      <button class="button button--error" data-for="js_error-popup">Close</button>
    </p>
  </div>
</div>
<?php unset($_SESSION["error"]);  } ?>
    <script>
      var addButtonTrigger = function addButtonTrigger(el) {
  el.addEventListener('click', function () {
    var popupEl = document.querySelector('.' + el.dataset.for);
    popupEl.classList.toggle('popup--visible');
  });
};

Array.from(document.querySelectorAll('button[data-for]')).
forEach(addButtonTrigger);
    </script>

</body>
</html>