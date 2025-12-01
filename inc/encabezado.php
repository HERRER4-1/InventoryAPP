<?php
if (!isset($_SESSION))
    exit("<script>window.location.href = '../';</script>");
?>
<?php
const NOMBRE_NEGOCIO = "Inventory<b>APP</b>";
const THEME = "skin-gray";
?>
<!DOCTYPE html>
<html>

<head>

    <title>InventoryAPP</title>
    <link rel="icon" type="image/png" href="./img/favicon.png" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <link href="./css/pnotify.css" rel="stylesheet">

    <!-- SCRIPTS -->

    <script src="./lib/jquery.js"></script>
    <script src="./lib/bootstrap.js"></script>
    <script src="./lib/pnotify.js"></script>
    <script src="./lib/np.js"></script>
    <script src="./js/main.js"></script>

    <!-- Bootstrap 3.3.2 -->
    <link href="./public/css/display.css" rel="stylesheet">
    <!-- Bootstrap 3.3.2 -->
    <link href="./public/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css" />
    <!-- FontAwesome 4.3.0 -->
    <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.3.0/css/font-awesome.min.css" rel="stylesheet"
        type="text/css" />
    <!-- Ionicons 2.0.0 -->
    <link href="http://code.ionicframework.com/ionicons/2.0.0/css/ionicons.min.css" rel="stylesheet" type="text/css" />
    <!-- DATA TABLES -->
    <link href="./public/plugins/datatables/dataTables.bootstrap.css" rel="stylesheet" type="text/css" />
    <!-- Theme style -->
    <link href="./public/dist/css/AdminLTE.min.css" rel="stylesheet" type="text/css" />
    <!-- AdminLTE Skins. Choose a skin from the css/skins 
         folder instead of downloading all of them to reduce the load. -->
    <link href="./public/dist/css/skins/_all-skins.min.css" rel="stylesheet" type="text/css" />
    <!-- iCheck -->
    <link href="./public/plugins/iCheck/flat/blue.css" rel="stylesheet" type="text/css" />
    <!-- Morris chart -->
    <link href="./public/plugins/morris/morris.css" rel="stylesheet" type="text/css" />
    <!-- jvectormap -->
    <link href="./public/plugins/jvectormap/jquery-jvectormap-1.2.2.css" rel="stylesheet" type="text/css" />
    <!-- Date Picker -->
    <link href="./public/plugins/datepicker/datepicker3.css" rel="stylesheet" type="text/css" />
    <!-- Daterange picker -->
    <link href="./public/plugins/daterangepicker/daterangepicker-bs3.css" rel="stylesheet" type="text/css" />
    <!-- bootstrap wysihtml5 - text editor -->
    <link href="./public/plugins/bootstrap-wysihtml5/bootstrap3-wysihtml5.min.css" rel="stylesheet" type="text/css" />
</head>
<style>
    /* Forzar navbar oscuro por encima de cualquier override */
    body.skin-gray .main-header .navbar {
        background-color: #39404cff !important;
    }

    body.skin-gray .main-header .logo {
        background-color: #2c313dff !important;
    }

    /* TEMA GRIS PERSONALIZADO CON TEXTO BLANCO */
    .skin-gray .main-header .navbar,
    .main-header .navbar {
        background-color: #39404cff !important;
        /* barra superior */
        border-color: #4a5568 !important;
    }

    .skin-gray .main-header .logo,
    .main-header .logo {
        background-color: #2c313dff !important;
        /* InventoryAPP */
        color: #ffffff !important;
        border-color: #2d3748 !important;
    }

    .skin-gray .main-sidebar,
    .main-sidebar {
        background-color: #2c313dff !important;
        /*navbar */
    }

    .skin-gray .sidebar-menu>li.header,
    .sidebar-menu>li.header {
        background-color: #1a202c !important;
        color: #ffffff !important;
    }

    .skin-gray .sidebar-menu li>a,
    .sidebar-menu li>a {
        color: #ffffff !important;
    }

    .skin-gray .sidebar-menu li>a:hover,
    .sidebar-menu li>a:hover {
        background-color: #4a5568 !important;
        color: #ffffff !important;
    }

    .skin-gray .sidebar-menu li.active>a,
    .sidebar-menu li.active>a {
        background-color: #4a5568 !important;
        color: #ffffff !important;
    }

    .skin-gray .navbar-custom-menu .navbar-nav>li>a,
    .navbar-custom-menu .navbar-nav>li>a {
        color: #ffffff !important;
    }

    .skin-gray .navbar-custom-menu .navbar-nav>li>a:hover,
    .navbar-custom-menu .navbar-nav>li>a:hover {
        background-color: #718096 !important;
        color: #ffffff !important;
    }

    /* Texto blanco para el usuario en el sidebar */
    .skin-gray .user-panel>.info,
    .user-panel>.info {
        color: #ffffff !important;
    }

    .skin-gray .user-panel>.info>a,
    .user-panel>.info>a {
        color: #ffffff !important;
    }

    .skin-gray .user-panel>.info>p,
    .user-panel>.info>p {
        color: #ffffff !important;
        font-weight: 600;
    }

    /* Iconos en blanco */
    .skin-gray .sidebar-menu li>a>i,
    .sidebar-menu li>a>i {
        color: #e2e8f0 !important;
    }

    .skin-gray .sidebar-menu li>a:hover>i,
    .sidebar-menu li>a:hover>i {
        color: #ffffff !important;
    }

    /* Flechas del menú en blanco */
    .skin-gray .sidebar-menu li>a>.fa-angle-left,
    .sidebar-menu li>a>.fa-angle-left {
        color: #e2e8f0 !important;
    }

    /* Submenús */
    .skin-gray .treeview-menu>li>a,
    .treeview-menu>li>a {
        color: #e2e8f0 !important;
    }

    .skin-gray .treeview-menu>li>a:hover,
    .treeview-menu>li>a:hover {
        color: #ffffff !important;
        background-color: #4a5568 !important;
    }

    /* Toggle button del sidebar */
    .skin-gray .sidebar-toggle,
    .sidebar-toggle {
        color: #ffffff !important;
    }

    .skin-gray .sidebar-toggle:hover,
    .sidebar-toggle:hover {
        background-color: #718096 !important;
        color: #ffffff !important;
    }

    /* Icon bars del toggle */
    .skin-gray .sidebar-toggle .icon-bar,
    .sidebar-toggle .icon-bar {
        background-color: #ffffff !important;
    }
</style>