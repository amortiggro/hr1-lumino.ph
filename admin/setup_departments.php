<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

include 'header.php';
?>

<body class="vertical light">
    <div class="wrapper">
        <?php
        include 'topbar.php';
        include 'sidebar.php';
        ?>

        <main role="main" class="main-content">
            <div class="container-fluid">
                <div class="row mb-3">
                    <div class="col-6">
                        <h2>Positions</h2>
                    </div>
                    <div class="col-6 text-right">
                        <button class="btn btn-success float-right" data-toggle="modal" data-target="#positionModal"
                            onclick="openAddPositionModal()">Add Position</button>
                    </div>
                </div>

                <div id="position-alert"></div>

                <div class="card">
                    <div class="card-body">
                        <table class="table table-striped" id="positionsTable">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- DataTables AJAX -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include 'footer.php'; ?>

    <!-- Position Modal -->
    <div class="modal fade" id="positionModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <form id="positionForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="positionModalTitle">Add Position</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="position_id" id="position_id">
                        <div class="form-group">
                            <label for="position_name">Position Name</label>
                            <input type="text" name="name" id="position_name" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">Save</button>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <script>

        var table; // declare globally

        $(document).ready(function () {


            table = $('#positionsTable').DataTable({
                ajax: 'setup_positions_crud.php?mode=list',
                columns: [
                    { data: 'id', visible: false },
                    { data: 'name' },
                    {
                        data: 'id', render: function (data, type, row) {
                            return `<button class="btn btn-sm btn-primary" onclick="editPosition(${data})">Edit</button>
                        <button class="btn btn-sm btn-danger" onclick="deletePosition(${data})">Delete</button>`;
                        }
                    }
                ],
                order: [[0, 'desc']] // <-- order by 2nd column (id) descending
            });


            // Submit Add/Edit
            $('#positionForm').submit(function (e) {
                e.preventDefault();
                let formData = $(this).serialize() + '&mode=save'; // <-- add mode=save
                $.ajax({
                    url: 'setup_positions_crud.php',
                    method: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function (res) {
                        if (res.status === 'success') {
                            $('#positionModal').modal('hide');
                            $('#positionForm')[0].reset();
                            table.ajax.reload();
                            $('#position-alert').html('<div class="alert alert-success">' + res.message + '</div>');
                        } else {
                            $('#position-alert').html('<div class="alert alert-danger">' + res.message + '</div>');
                        }
                    }
                });
            });

        });

        // Open Add Position Modal
        function openAddPositionModal() {
            $('#positionForm')[0].reset();
            $('#position_id').val('');
            $('#positionModalTitle').text('Add Position');
        }

        // Edit Position
        function editPosition(id) {
            $.getJSON('setup_positions_crud.php?mode=get', { id: id }, function (res) {
                if (res.status === 'success') {
                    $('#position_id').val(res.data.id);
                    $('#position_name').val(res.data.name);
                    $('#positionModalTitle').text('Edit Position');
                    $('#positionModal').modal('show');
                }
            });
        }


        // Delete Position
        function deletePosition(id) {
            ModalHelper.showConfirm('Are you sure you want to delete this position?', function () {
                $.post('setup_positions_crud.php?mode=delete', { id: id }, function (res) {
                    if (res.status === 'success') {
                        console.log(res.status);
                        table.ajax.reload();
                    } else {
                        ModalHelper.showAlert(res.message);
                    }
                }, 'json');
            });
        }

    </script>