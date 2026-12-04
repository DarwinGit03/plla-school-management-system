<div class="container-fluid">
    <?php if (!empty($success_message)): ?><div class="alert alert-success alert-dismissible fade show" role="status"><?= html_escape($success_message); ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endif; ?>
    <?php if (!empty($error_message)): ?><div class="alert alert-danger alert-dismissible fade show" role="alert"><?= html_escape($error_message); ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endif; ?>

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="get" action="<?= site_url('finance/payment-reminders'); ?>">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-6 col-xl-3">
                        <label class="form-label fw-semibold" for="reminder-school-year">School year</label>
                        <select class="form-select" name="school_year" id="reminder-school-year" required>
                            <option value="">Select school year</option>
                            <?php foreach ($school_years as $year): ?><option value="<?= html_escape($year->school_year); ?>" <?= $school_year === (string) $year->school_year ? 'selected' : ''; ?>><?= html_escape($year->school_year); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-xl-2">
                        <label class="form-label fw-semibold" for="reminder-grade">Grade</label>
                        <select class="form-select" name="grade" id="reminder-grade" <?= $school_year === '' ? 'disabled' : ''; ?>>
                            <option value="">All grades</option>
                            <?php foreach ($grades as $gradeOption): ?><option value="<?= html_escape($gradeOption->grade); ?>" <?= $grade === (string) $gradeOption->grade ? 'selected' : ''; ?>><?= html_escape($this->fee_configuration_model->grade_label($gradeOption->grade)); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-xl-2">
                        <label class="form-label fw-semibold" for="reminder-section">Section</label>
                        <select class="form-select" name="section" id="reminder-section" <?= $grade === '' ? 'disabled' : ''; ?>>
                            <option value="">All sections</option>
                            <?php foreach ($sections as $sectionOption): ?><option value="<?= html_escape($sectionOption->section); ?>" <?= $section === (string) $sectionOption->section ? 'selected' : ''; ?>><?= html_escape($sectionOption->section); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-xl-3">
                        <label class="form-label fw-semibold" for="reminder-search">Student</label>
                        <input class="form-control" type="search" name="search" id="reminder-search" value="<?= html_escape($search); ?>" placeholder="Name or student number">
                    </div>
                    <div class="col-12 col-xl-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-1" aria-hidden="true"></i>Filter</button>
                        <a class="btn btn-outline-secondary" href="<?= site_url('finance/payment-reminders'); ?>">Clear</a>
                    </div>
                </div>
                <p class="form-text mb-0 mt-3">Balances include assessed fees less posted payments. Voided payments do not reduce the balance. Reminders go to a saved guardian email.</p>
            </form>
        </div>
    </section>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="small text-secondary">Students with balance</div><div class="h3 fw-bold text-primary mb-0"><?= number_format(count($students)); ?></div></div></div></div>
        <div class="col-12 col-md-6"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="small text-secondary">Outstanding balance shown</div><div class="h3 fw-bold text-warning-emphasis mb-0">PHP <?= number_format((float) $total_balance, 2); ?></div></div></div></div>
    </div>

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <div><h2 class="h5 fw-bold mb-1">Students with outstanding payments</h2><p class="small text-secondary mb-0"><?= $school_year !== '' ? 'School year ' . html_escape($school_year) : 'Select a school year to view outstanding balances.'; ?></p></div>
            <span class="small text-secondary"><?= number_format(count($students)); ?> students</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th class="ps-3">Student no.</th><th>Student</th><th>Grade</th><th>Section</th><th>Unpaid items</th><th class="text-end">Outstanding</th><th>Guardian email</th><th class="text-end pe-3">Action</th></tr></thead>
                <tbody>
                <?php if (!$students): ?>
                    <tr><td colspan="8" class="text-center text-secondary py-5"><?= $school_year !== '' ? 'No students with outstanding fee balances match these filters.' : 'Choose a school year to see students with unpaid fees.'; ?></td></tr>
                <?php else: foreach ($students as $student): $studentName = trim(implode(' ', array_filter([$student->first_name, $student->middle_name, $student->last_name, $student->suffix]))); $hasGuardianEmail = filter_var((string) $student->guardian_email, FILTER_VALIDATE_EMAIL); ?>
                    <tr>
                        <td class="ps-3 fw-semibold"><?= html_escape($student->student_no ?: '—'); ?></td>
                        <td><?= html_escape($studentName); ?></td>
                        <td><?= html_escape($student->grade_level); ?></td>
                        <td><?= html_escape($student->section_name); ?></td>
                        <td><?= (int) $student->outstanding_items; ?></td>
                        <td class="text-end fw-semibold text-danger">PHP <?= number_format((float) $student->outstanding_balance, 2); ?></td>
                        <td><?php if ($hasGuardianEmail): ?><span title="Reminder will be sent to this saved guardian contact"><?= html_escape($student->guardian_email); ?></span><?php else: ?><span class="badge text-bg-secondary">No valid email</span><?php endif; ?></td>
                        <td class="text-end pe-3">
                            <?php if ($hasGuardianEmail): ?>
                                <form method="post" action="<?= site_url('finance/payment-reminders/email/' . (int) $student->enrollment_id); ?>" onsubmit="return confirm('Send a payment reminder to the saved guardian email for this student?');">
                                    <input type="hidden" name="<?= html_escape($this->security->get_csrf_token_name()); ?>" value="<?= html_escape($this->security->get_csrf_hash()); ?>">
                                    <input type="hidden" name="school_year" value="<?= html_escape($school_year); ?>">
                                    <input type="hidden" name="grade" value="<?= html_escape($grade); ?>">
                                    <input type="hidden" name="section" value="<?= html_escape($section); ?>">
                                    <input type="hidden" name="search" value="<?= html_escape($search); ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-primary"><i class="fas fa-envelope me-1" aria-hidden="true"></i>Email reminder</button>
                                </form>
                            <?php else: ?><button type="button" class="btn btn-sm btn-outline-secondary" disabled>Email reminder</button><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
