<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

// Fetch positions for the form
$stmt = $conn->prepare("SELECT id, name FROM positions WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$positions = $stmt->fetchAll();

include 'header.php';
?>

<body class="vertical light">
    <div class="wrapper">
        <?php include 'topbar.php';
        include 'sidebar.php'; ?>

        <main role="main" class="main-content">
            <div class="container-fluid">
                <div class="row mb-3">
                    <div class="col-6">
                        <h2>Job Postings</h2>
                    </div>
                    <div class="col-6 text-right">
                        <button class="btn btn-success" onclick="openAddJobModal()">Add Job</button>
                    </div>
                </div>

                <div id="job-alert"></div>

                <div class="card">
                    <div class="card-body">
                        <table class="table table-striped" id="jobsTable">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Position</th>
                                    <th>Type</th>
                                    <th>Location</th>
                                    <th>Salary</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include 'footer.php'; ?>

    <!-- Job Modal -->
    <div class="modal fade" id="jobModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="jobForm">
                    <div class="modal-header">
                        <h5 class="modal-title">Add Job</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body px-5">
                        <input type="hidden" name="job_id" id="job_id">

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold">Job Title</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fe fe-briefcase"></i></span>
                                        </div>
                                        <input type="text" name="title" id="title" class="form-control"
                                            placeholder="e.g. Senior Software Engineer" required>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold">Position</label>
                                    <select name="position_id" id="position_id_form" class="form-control" required>
                                        <option value="">-- Select --</option>
                                        <?php foreach ($positions as $pos): ?>
                                            <option value="<?= $pos['id'] ?>"><?= htmlspecialchars($pos['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold">Job Type</label>
                                    <select name="jobType" id="jobType" class="form-control">
                                        <option value="full-time">Full-time</option>
                                        <option value="part-time">Part-time</option>
                                        <option value="contract">Contract</option>
                                        <option value="remote">Remote</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-weight-bold">Location</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fe fe-map-pin"></i></span>
                                </div>
                                <input type="text" name="location" id="location" class="form-control"
                                    placeholder="e.g. Remote, Manila, etc.">
                            </div>
                        </div>

                        <div class="row bg-light p-3 rounded mb-4 mx-0">
                            <div class="col-md-6">
                                <label class="font-weight-bold">Min Salary</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">₱</span>
                                    </div>
                                    <input type="number" name="salaryMin" id="salaryMin" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="font-weight-bold">Max Salary</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">₱</span>
                                    </div>
                                    <input type="number" name="salaryMax" id="salaryMax" class="form-control">
                                </div>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Description</label>
                            <textarea name="description" id="description" class="form-control" rows="3"
                                placeholder="Overview of the role..."></textarea>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Key Responsibilities</label>
                            <textarea name="keyresponsibilities" id="keyresponsibilities" class="form-control" rows="3"
                                placeholder="What will they do?"></textarea>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Qualifications</label>
                            <textarea name="qualifications" id="qualifications" class="form-control" rows="3"
                                placeholder="Requirements..."></textarea>
                        </div>
                    </div>

                    <div class="modal-footer border-0 px-5 pb-4">
                        <button type="button" class="btn btn-secondary rounded-pill px-4"
                            data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Save Job Posting</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <script>
        $(document).ready(function () {
            var table = $('#jobsTable').DataTable({
                ajax: 'jobs_crud.php?action=list',
                columns: [
                    { data: 'title' },
                    { data: 'position' },
                    { data: 'job_type' },
                    { data: 'location' },
                    { data: 'salary' },
                    {
                        data: 'id', render: function (d) {
                            return `<button class="btn btn-sm btn-primary me-1" onclick="editJob(${d})">Edit</button>
                        <button class="btn btn-sm btn-danger" onclick="deleteJob(${d})">Delete</button>`;
                        }
                    }
                ]
            });

            $('#jobForm').submit(function (e) {
                e.preventDefault();
                $.post('jobs_crud.php', $(this).serialize(), function (res) {
                    if (res.status === 'success') {
                        $('#jobModal').modal('hide');
                        $('#jobForm')[0].reset();
                        table.ajax.reload();
                        $('#job-alert').html('<div class="alert alert-success">' + res.message + '</div>');
                    } else {
                        $('#job-alert').html('<div class="alert alert-danger">' + res.message + '</div>');
                    }
                }, 'json');
            });
        });

        function openAddJobModal() {
            $('#jobForm')[0].reset();
            $('#job_id').val('');
            $('#jobModal .modal-title').text('Add Job');
            $('#jobModal').modal('show');
        }

        function editJob(id) {
            $.getJSON('jobs_crud.php?action=get', { id: id }, function (res) {
                if (res.status === 'success') {
                    $('#job_id').val(res.data.id);
                    $('#title').val(res.data.title);
                    $('#position_id_form').val(res.data.position_id);
                    $('#jobType').val(res.data.job_type);
                    $('#location').val(res.data.location);
                    $('#salaryMin').val(res.data.salary_min);
                    $('#salaryMax').val(res.data.salary_max);
                    $('#description').val(res.data.description);
                    $('#keyresponsibilities').val(res.data.keyresponsibilities);
                    $('#qualifications').val(res.data.qualifications);
                    $('#jobModal .modal-title').text('Edit Job');
                    $('#jobModal').modal('show');
                }
            });
        }

        function deleteJob(id) {
            ModalHelper.showConfirm('Are you sure?', function () {
                $.post('jobs_crud.php?action=delete', { id: id }, function (res) {
                    if (res.status === 'success') {
                        $('#jobsTable').DataTable().ajax.reload();
                    } else {
                        ModalHelper.showAlert(res.message);
                    }
                }, 'json');
            });
        }
    </script>