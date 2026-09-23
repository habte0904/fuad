<?php
if ($_POST['action'] === 'delete') {
    // Perform delete action
    echo 'Delete action performed';
} elseif ($_POST['action'] === 'update') {
    // Perform update action
    echo 'Update action performed';
} elseif ($_POST['action'] === 'status') {
    // Perform status check action
    echo 'Status check action performed';
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Right-Click Example</title>
    <link rel="stylesheet" type="text/css" href="styles.css">
    <style>
        #contextMenu {
    display: none;
    position: absolute;
    background-color: #fff;
    border: 1px solid #ccc;
    padding: 0;
    z-index: 9999;
}

#contextMenu ul {
    list-style: none;
    margin: 0;
    padding: 0;
}

#contextMenu ul li {
    padding: 5px;
    cursor: pointer;
}

#contextMenu ul li:hover {
    background-color: #f5f5f5;
}
    </style>
</head>
<body>
    <button id="myButton">Right-click me</button>

    <div id="contextMenu">
        <ul>
            <li><a href="#" id="delete">Delete</a></li>
            <li><a href="#" id="update">Update</a></li>
            <li><a href="#" id="status">Status Check</a></li>
        </ul>
    </div>

    <script src="script.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
    var myButton = document.querySelector('#myButton');
    var contextMenu = document.querySelector('#contextMenu');
    var deleteOption = document.querySelector('#delete');
    var updateOption = document.querySelector('#update');
    var statusOption = document.querySelector('#status');

    myButton.addEventListener('contextmenu', function(e) {
        e.preventDefault();

        var posX = e.clientX;
        var posY = e.clientY;

        contextMenu.style.top = posY + 'px';
        contextMenu.style.left = posX + 'px';
        contextMenu.style.display = 'block';
    });

    document.addEventListener('click', function() {
        contextMenu.style.display = 'none';
    });

    deleteOption.addEventListener('click', function(e) {
        e.preventDefault();
        alert('Delete action performed');
        contextMenu.style.display = 'none';
    });

    updateOption.addEventListener('click', function(e) {
        e.preventDefault();
        alert('Update action performed');
        contextMenu.style.display = 'none';
    });

    statusOption.addEventListener('click', function(e) {
        e.preventDefault();
        alert('Status check action performed');
        contextMenu.style.display = 'none';
    });
});
    </script>
    <script>
        deleteOption.addEventListener('click', function(e) {
    e.preventDefault();
    performAction('delete');
    contextMenu.style.display = 'none';
});

updateOption.addEventListener('click', function(e) {
    e.preventDefault();
    performAction('update');
    contextMenu.style.display = 'none';
});

statusOption.addEventListener('click', function(e) {
    e.preventDefault();
    performAction('status');
    contextMenu.style.display = 'none';
});

function performAction(action) {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', 'actions.php', true);
    xhr.setRequestHeader('Content-type', 'application/x-www-form-urlencoded');
    xhr.onreadystatechange = function() {
        if (xhr.readyState === XMLHttpRequest.DONE && xhr.status === 200) {
            alert(xhr.responseText);
        }
    };
    xhr.send('action=' + action);
}
    </script>
</body>
</html>