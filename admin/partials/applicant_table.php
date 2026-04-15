<div class="table-responsive">
    <table class="table table-bordered table-hover">
        <thead class="thead-light">
            <tr>
                <th>#</th>
                <th>Applicant</th>
                <th>Resume</th>
                <th>Status</th>
                <th>Applied At</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($pending) > 0): ?>
                <?php foreach ($pending as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?></td>
                        <td>
                            <a href="../<?= $row['resume'] ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                View Resume
                            </a>
                        </td>
                        <td>
                            <?php
                            $status = $row['status'];
                            $badgeClass = 'badge-warning';
                            if ($status === 'passed' || $status === 'passed_screening' || $status === 'passed_initial' || $status === 'hired')
                                $badgeClass = 'badge-success';
                            if ($status === 'failed' || $status === 'failed_initial' || $status === 'rejected')
                                $badgeClass = 'badge-danger';
                            if ($status === 'assigned')
                                $badgeClass = 'badge-info';
                            ?>
                            <span class="badge view-screening <?= $badgeClass ?>" style="cursor: pointer;"
                                data-id="<?= $row['id'] ?>"
                                data-name="<?= htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?>"
                                title="Click to view AI analysis">
                                <?= ucfirst(str_replace('_', ' ', $status)) ?>
                            </span>
                        </td>
                        <td><?= date('M d, Y h:i A', strtotime($row['applied_at'])) ?></td>
                        <td>
                            <?php if (empty($row['assigned_hr'])): ?>
                                <button class="btn btn-sm btn-warning assign-hr" data-id="<?= $row['id'] ?>"
                                    data-name="<?= htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?>">
                                    Assign to HR
                                </button>
                            <?php else: ?>
                                Assigned to <?= htmlspecialchars(strtoupper($row['assigned_hr_name'] ?? 'N/A')) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center text-muted">
                        No applicants found
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>