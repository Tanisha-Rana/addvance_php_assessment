<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AutoFix HelpDesk</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8f9fa; margin: 0; padding: 20px; color: #333; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 20px; }
        .header h1 { margin: 0; color: #0056b3; }
        .btn-logout { background: #dc3545; color: white; padding: 8px 15px; text-decoration: none; border-radius: 4px; font-weight: bold; }
        .btn-logout:hover { background: #c82333; }
        
        .form-section { background: #f1f3f5; padding: 15px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #e2e6ea; }
        .form-section h3 { margin-top: 0; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        .btn-submit { background: #28a745; color: white; border: none; padding: 10px 15px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .btn-submit:hover { background: #218838; }
        
        .error-msg { color: #dc3545; font-size: 14px; margin-top: 5px; display: none; }

        .tabs { display: flex; margin-bottom: 15px; border-bottom: 1px solid #dee2e6; }
        .tab { padding: 10px 20px; cursor: pointer; background: #e9ecef; border: 1px solid #dee2e6; border-bottom: none; margin-right: 5px; border-radius: 4px 4px 0 0; }
        .tab.active { background: white; border-bottom: 1px solid white; font-weight: bold; color: #0056b3; margin-bottom: -1px; position: relative; z-index: 1; }
        
        .ticket-list { border: 1px solid #dee2e6; border-top: none; padding: 15px; border-radius: 0 4px 4px 4px; background: white; }
        .ticket-item { padding: 15px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; }
        .ticket-item:last-child { border-bottom: none; }
        .ticket-title { font-weight: bold; font-size: 16px; margin-bottom: 5px; }
        .ticket-meta { font-size: 13px; color: #6c757d; }
        .badge { padding: 4px 8px; border-radius: 12px; font-size: 12px; font-weight: bold; color: white; }
        .badge.open { background: #ffc107; color: #212529; }
        .badge.closed { background: #6c757d; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>AutoFix HelpDesk</h1>
        <div>
            Welcome, <strong><?= htmlspecialchars($_SESSION['user']) ?></strong> | 
            <a href="auth.php?action=logout" class="btn-logout">Logout</a>
        </div>
    </div>

    <div class="form-section">
        <h3>Create New Ticket</h3>
        <form id="ticketForm">
            <div class="form-group">
                <label for="title">Ticket Title/Issue:</label>
                <input type="text" id="title" name="title" placeholder="Describe the issue...">
                <div id="titleError" class="error-msg">Title is required and must be at least 5 characters long.</div>
            </div>
            <div class="form-group">
                <label for="assignedTo">Assign To:</label>
                <select id="assignedTo" name="assignedTo">
                    <option value="">-- Select Department / Employee --</option>
                    <option value="IT Support">IT Support</option>
                    <option value="HR Department">HR Department</option>
                    <option value="Maintenance">Maintenance</option>
                    <option value="Admin">Admin</option>
                </select>
                <div id="assignedToError" class="error-msg">Please select an assignee.</div>
            </div>
            <button type="submit" class="btn-submit">Submit Ticket</button>
        </form>
    </div>

    <div>
        <div class="tabs">
            <div class="tab active" data-status="All" onclick="filterTickets('All')">All Tickets</div>
            <div class="tab" data-status="Open" onclick="filterTickets('Open')">Open Tickets</div>
            <div class="tab" data-status="Closed" onclick="filterTickets('Closed')">Closed Tickets</div>
        </div>
        <div class="ticket-list" id="ticketList">
            Loading tickets...
        </div>
    </div>
</div>

<script>
    let allTickets = [];

    document.addEventListener("DOMContentLoaded", function() {
        loadTickets();

        document.getElementById('ticketForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // JS Validation
            const title = document.getElementById('title').value.trim();
            const assignedTo = document.getElementById('assignedTo').value;
            let isValid = true;

            if (title.length < 5) {
                document.getElementById('titleError').style.display = 'block';
                isValid = false;
            } else {
                document.getElementById('titleError').style.display = 'none';
            }

            if (assignedTo === '') {
                document.getElementById('assignedToError').style.display = 'block';
                isValid = false;
            } else {
                document.getElementById('assignedToError').style.display = 'none';
            }

            if (!isValid) return;

            // AJAX Submission via Fetch API
            const formData = new FormData();
            formData.append('title', title);
            formData.append('assignedTo', assignedTo);

            fetch('api.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    document.getElementById('ticketForm').reset();
                    loadTickets(); // Reload list after submitting
                } else {
                    alert(data.error);
                }
            })
            .catch(err => console.error(err));
        });
    });

    function loadTickets() {
        fetch('api.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                allTickets = data.data;
                
                // Retain current tab filter
                const activeTab = document.querySelector('.tab.active');
                const status = activeTab ? activeTab.getAttribute('data-status') : 'All';
                
                renderTickets(status);
            }
        })
        .catch(err => console.error(err));
    }

    function filterTickets(status) {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        document.querySelector(`.tab[data-status="${status}"]`).classList.add('active');
        renderTickets(status);
    }

    function renderTickets(filterStatus) {
        const list = document.getElementById('ticketList');
        list.innerHTML = '';

        let filtered = allTickets;
        if (filterStatus !== 'All') {
            filtered = allTickets.filter(t => t.status === filterStatus);
        }

        // Sort by date (newest first)
        filtered.sort((a, b) => new Date(b.date) - new Date(a.date));

        if (filtered.length === 0) {
            list.innerHTML = '<div style="color: #666; text-align: center; padding: 20px;">No tickets found.</div>';
            return;
        }

        filtered.forEach(ticket => {
            const item = document.createElement('div');
            item.className = 'ticket-item';
            
            const badgeClass = ticket.status.toLowerCase() === 'open' ? 'open' : 'closed';

            item.innerHTML = `
                <div>
                    <div class="ticket-title">#${ticket.id} - ${ticket.title}</div>
                    <div class="ticket-meta">Assigned to: <strong>${ticket.assignedTo}</strong> | Created: ${ticket.date}</div>
                </div>
                <div>
                    <span class="badge ${badgeClass}">${ticket.status}</span>
                </div>
            `;
            list.appendChild(item);
        });
    }
</script>

</body>
</html>
