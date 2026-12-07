
<?php

$activePage = $activePage ?? "";

?>

<style>

    /* SIDEBAR */

    .admin-sidebar {
        position: fixed;
        top: 0;
        left: 0;
        width: 240px;
        height: 100vh;
        background: #910202;
        color: white;
        padding: 25px 15px;
        display: flex;
        flex-direction: column;
        z-index: 1000;
        overflow-y: auto;
    }

    /* LOGO */

    .admin-sidebar .logo {
        text-align: center;
        font-size: 28px;
        font-weight: bold;
        margin-bottom: 45px;
    }

    .admin-sidebar .logo span {
        color: #ffb000;
    }

    /* MENU */

    .admin-sidebar .menu {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .admin-sidebar .menu li {
        margin-bottom: 12px;
    }

    .admin-sidebar .menu a {
        display: block;
        width: 100%;
        padding: 14px 18px;
        color: white;
        text-decoration: none;
        border-radius: 8px;
        font-size: 18px;
        background: transparent;
        transition: background 0.2s ease;
    }

    /* ACTIVE MENU */

    .admin-sidebar .menu a.active {
        background: #dc560e;
    }

    /* MENU HOVER */

    .admin-sidebar .menu a:not(.active):hover {
        background: #a92b05;
    }

    /* LOGOUT CONTAINER */

    .admin-sidebar .logout {
        margin-top: auto;
        padding-top: 20px;
    }

    /* LOGOUT BUTTON */

    .admin-sidebar .logout a {
        display: block !important;
        width: 100%;
        text-align: center;
        padding: 12px !important;
        background: transparent !important;
        color: white !important;
        border: 1px solid rgba(255, 255, 255, 0.6) !important;
        border-radius: 8px;
        text-decoration: none;
        font-size: 16px;
        font-weight: bold;
        transition: 0.2s ease;
    }

    /* LOGOUT HOVER */

    .admin-sidebar .logout a:hover {
        background: #dc560e !important;
        border-color: #dc560e !important;
    }

    /* RESPONSIVE */

    @media (max-width: 900px) {

        .admin-sidebar {
            width: 200px;
        }

    }

    @media (max-width: 600px) {

        .admin-sidebar {
            position: relative;
            width: 100%;
            height: auto;
            min-height: auto;
        }

        .admin-sidebar .logout {
            margin-top: 20px;
        }

    }

</style>


<!-- SIDEBAR HTML -->

<aside class="admin-sidebar">

    <!-- LOGO -->

    <div class="logo">
        Chick <span>Go</span>
    </div>


    <!-- NAVIGATION MENU -->

    <ul class="menu">

        <li>
            <a
                href="dashboard.php"
                class="<?= $activePage === 'dashboard' ? 'active' : '' ?>"
            >
                Dashboard
            </a>
        </li>

        <li>
            <a
                href="orders.php"
                class="<?= $activePage === 'orders' ? 'active' : '' ?>"
            >
                Orders
            </a>
        </li>

        <li>
            <a
                href="products.php"
                class="<?= $activePage === 'products' ? 'active' : '' ?>"
            >
                Products
            </a>
        </li>

    </ul>


    <!-- LOGOUT -->

    <div class="logout">

        <a href="logout.php">
            Logout
        </a>

    </div>

</aside>
