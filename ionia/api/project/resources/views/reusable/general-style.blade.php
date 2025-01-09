
    <div id="message" class="d-none"></div>
    <style>
    /* Global Background Color */
    body {
        background-color:rgb(201, 201, 222);
        color: #fff;
        font-family: Arial, sans-serif;
    }
    .main-title {
    font-size: 2rem;
    position: absolute;
    top: 20px;
    left: 20px;
    font-weight: bold;
    color: #EDC9AF;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
    z-index: 1000;
}
.custom-container {
        background-color: #2c2c3a;
        border-radius: 10px;
        padding: 20px;
        margin: 20px auto;
        max-width: 90%;
        min-width: 300px;
        width: auto;
        display: inline-block;
    }

    /* Alignment Options */
    .align-left {
        margin-right: auto;
        margin-left: 0;
    }

    .align-center {
        margin-left: auto;
        margin-right: auto;
    }

    .align-right {
        margin-left: auto;
        margin-right: 0;
    }

    /* Button Container */
    .button-container {
        display: flex;
        gap: 10px;
    }

    /* General Button Styling */
    .custom-btn {
        background-color: #007bff;
        color: #fff;
        padding: 10px 20px;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .custom-btn:hover {
        background-color: #0056b3;
    }

    .custom-btn:disabled {
        background-color: #999;
        cursor: not-allowed;
    }

    /* Form Styling */
    form {
        margin-bottom: 20px;
    }

    /* Console Styles */
    #console-container {
        background-color: #333;
        color: #00FF00;
        border-radius: 10px;
        padding: 10px;
        max-height: 50vh;
        overflow-y: auto;
    }

    #console-button {
        background-color: #007bff;
        color: #fff;
        border-radius: 8px;
        padding: 8px 14px;
        cursor: pointer;
    }
</style>
