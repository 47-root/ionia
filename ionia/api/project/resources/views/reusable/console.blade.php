<style>
    /* Console Container */
    #console-container {
        position: fixed;
        bottom: 20px;
        right: 20px;
        width: 40vw;
        max-height: 60vh;
        overflow-y: auto;
        z-index: 1000;
        background-color: #1e1e1e;
        color: #dcdcdc;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        padding: 10px;
        visibility: hidden;
        height: 0;
        transition: height 0.3s ease, visibility 0.3s ease;
    }

    /* Console Toggle Button */
    #console-button {
        position: fixed;
        bottom: 20px;
        right: 20px;
        background-color: #007bff;
        color: #fff;
        padding: 8px 14px;
        border-radius: 10px;
        cursor: pointer;
        z-index: 1001;
    }

    /* Expanded Console */
    #console-container.expanded {
        visibility: visible;
        height: 50vh;
    }

    /* Console Content */
    #console-content {
        white-space: pre-wrap;
        font-family: monospace;
        font-size: 0.9rem;
        line-height: 1.4;
    }

    /* Console Header */
    #console-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
        border-bottom: 1px solid #444;
        padding-bottom: 5px;
    }

    /* Clear Console Button */
    #clear-console {
        background-color: #dc3545;
        border: none;
        color: #fff;
        padding: 5px 10px;
        border-radius: 5px;
        cursor: pointer;
    }
</style>

<!-- Toggle Button -->
<div id="console-button" onclick="toggleConsole()">Console</div>

<!-- Console Container -->
<div id="console-container">
    <div id="console-header">
        <span>Debug Console</span>
        <button id="clear-console" onclick="clearConsole()">Clear</button>
    </div>
    <div id="console-content"></div>
</div>

<script>
    /**
     * Toggle the console visibility
     */
    function toggleConsole() {
        const consoleContainer = document.getElementById('console-container');
        const isExpanded = consoleContainer.classList.toggle('expanded');

        if (isExpanded) {
            consoleContainer.scrollTop = consoleContainer.scrollHeight;
        }
    }

    /**
     * Display messages in the console
     */
    function showConsole(type, message) {
        const consoleContent = document.getElementById('console-content');
        const timestamp = new Date().toLocaleTimeString();

        const formattedMessage = `[${timestamp}] [${type.toUpperCase()}] ${message}`;
        consoleContent.textContent += formattedMessage + '\n';

        const consoleContainer = document.getElementById('console-container');
        if (consoleContainer.classList.contains('expanded')) {
            consoleContainer.scrollTop = consoleContainer.scrollHeight;
        }
    }

    /**
     * Clear the console output
     */
    function clearConsole() {
        document.getElementById('console-content').textContent = '';
    }
</script>
