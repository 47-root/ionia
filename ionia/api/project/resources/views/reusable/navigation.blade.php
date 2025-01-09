<div class="d-flex justify-content-end my-4 navigation-panel">
    <a href="/dashboard" class="nav-link {{ request()->is('dashboard') ? 'active' : '' }}">Dashboard</a>
    <a href="/wallet-manager" class="nav-link {{ request()->is('wallet-manager') ? 'active' : '' }}">Wallets</a>
    <a href="/home" class="nav-link {{ request()->is('home') ? 'active' : '' }}">Home</a>
    <a href="/login" class="nav-link {{ request()->is('login') ? 'active' : '' }}">Login</a>
    <a href="/schedule" class="nav-link {{ request()->is('schedule') ? 'active' : '' }}">Schedule</a>
</div>

<style>
    .navigation-panel {
        background-color: #1F305E;
        padding: 10px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .nav-link {
        margin: 0 15px;
        text-decoration: none;
        color: #007bff;
        transition: color 0.3s ease;
    }

    .nav-link:hover {
        color: #0056b3;
    }

    /* Style for the active link */
    .nav-link.active {
        color: #EDC9AF; /* Highlight color for the active page */
        font-weight: bold;
        border-bottom: 2px solid #EDC9AF; /* Optional underline to indicate active link */
    }
</style>
