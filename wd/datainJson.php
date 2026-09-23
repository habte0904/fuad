<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Display Users</title>
    <style>
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 8px; }
        th { background-color: #f2f2f2; }
        .pagination { margin-top: 10px; }
        .pagination a { margin: 0 5px; }
    </style>
</head>
<body>
    <h1>User List</h1>
    <input type="text" id="search" placeholder="Search by name" />
    <button id="exportBtn">Export to Excel</button>
    <table id="userTable">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
    <div class="pagination" id="pagination"></div>

    <script>
        let currentPage = 1;

        function fetchData(page = 1, search = '') {
            fetch(`path/to/your/php_script.php?page=${page}&search=${search}`)
                .then(response => response.json())
                .then(data => {
                    const tableBody = document.querySelector('#userTable tbody');
                    const pagination = document.getElementById('pagination');
                    tableBody.innerHTML = '';
                    pagination.innerHTML = '';

                    data.data.forEach(user => {
                        const row = document.createElement('tr');
                        row.innerHTML = `<td>${user.id}</td><td>${user.name}</td><td>${user.email}</td>`;
                        tableBody.appendChild(row);
                    });

                    // Create pagination
                    const totalPages = Math.ceil(data.total / 5);
                    for (let i = 1; i <= totalPages; i++) {
                        const pageLink = document.createElement('a');
                        pageLink.innerText = i;
                        pageLink.href = '#';
                        pageLink.onclick = (e) => {
                            e.preventDefault();
                            fetchData(i, search);
                        };
                        pagination.appendChild(pageLink);
                    }
                })
                .catch(error => console.error('Error fetching data:', error));
        }

        document.getElementById('search').addEventListener('input', function() {
            fetchData(currentPage, this.value);
        });

        document.getElementById('exportBtn').addEventListener('click', function() {
            window.location.href = 'path/to/export.php';
        });

        // Initial fetch
        fetchData();
    </script>
</body>
</html>