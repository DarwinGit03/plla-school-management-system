<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Finance extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->requireLogin();

        $this->load->model(
            'finance/fee_configuration_model'
        );
        $this->load->model('finance/payment_model');
        $this->load->model('finance/finance_report_model');
        $this->load->library('Mail_service');
    }

    public function index()
    {
        $this->requirePermission('finance.fees.manage');
        $years = $this->fee_configuration_model->get_school_years();
        $year_values = array_map(function ($year) { return (string) $year->school_year; }, $years);
        $school_year = $this->resolve_school_year_filter($year_values, 'school_year');
        $selected_year_deletion = $school_year !== ''
            ? $this->fee_configuration_model->check_draft_school_year_deletable($school_year)
            : ['ok' => false, 'message' => ''];
        $configurations = $this->fee_configuration_model->get_configurations_by_year($school_year);
        $year_statuses = array_unique(array_map(function ($configuration) { return $configuration->status; }, $configurations));
        $selected_year_status = count($year_statuses) === 1 ? reset($year_statuses) : '';
        $this->load->view('dashboard/layouts/master', [
            'title' => 'Fee Configurations',
            'page_title' => 'Fee Configurations',
            'page_subtitle' => 'Review school year, grade, payment mode, and fee configuration status.',
            'breadcrumb' => ['Finance', 'Fee Configurations'],
            'content' => 'finance/configurations/index',
            'page_scripts' => ['assets/js/finance/configurations.js'],
            'configurations' => $configurations,
            'school_years' => $years,
            'year_inventory' => $this->fee_configuration_model->get_fee_year_inventory(),
            'selected_school_year' => $school_year,
            'selected_year_deletable' => $selected_year_deletion['ok'],
            'selected_year_status' => $selected_year_status
        ]);
    }

    /** Display collection totals and current fee balances by enrollment group. */
    public function reports()
    {
        $this->requirePermission('finance.reports.view');
        $filters = $this->finance_report_filters();
        $this->load->library('Student_service');

        // Use the same fee-year/grade and active academic-section sources as
        // the Student List so the filters always show the same choices.
        $years = array_map(function ($year) {
            return (object) ['year' => $year->school_year];
        }, $this->fee_configuration_model->get_school_years());
        $yearValues = array_map(function ($year) { return (string) $year->year; }, $years);
        if ($filters['school_year'] !== '' && !in_array($filters['school_year'], $yearValues, true)) {
            $filters['school_year'] = '';
            $filters['grade'] = '';
            $filters['section'] = '';
        }

        $grades = $filters['school_year'] !== ''
            ? $this->fee_configuration_model->get_grade_codes_by_year($filters['school_year'])
            : [];
        $gradeValues = array_map(function ($grade) { return (string) $grade->grade; }, $grades);
        if ($filters['grade'] !== '' && !in_array($filters['grade'], $gradeValues, true)) {
            $filters['grade'] = '';
            $filters['section'] = '';
        }
        if ($filters['grade'] !== '') {
            $gradeLabel = $this->fee_configuration_model->grade_label($filters['grade']);
            $filters['grade_values'] = array_values(array_unique([$filters['grade'], $gradeLabel]));
        } else {
            $filters['grade_values'] = [];
        }

        $sections = ($filters['school_year'] !== '' && $filters['grade'] !== '')
            ? $this->student_service->get_sections_by_year_and_grade($filters['school_year'], $filters['grade'])
            : [];
        $sectionValues = array_map(function ($section) { return (string) $section->section; }, $sections);
        if ($filters['section'] !== '' && !in_array($filters['section'], $sectionValues, true)) {
            $filters['section'] = '';
        }

        $data = $filters['_error'] === ''
            ? $this->finance_report_model->get_report($filters)
            : ['rows' => [], 'assessed' => 0, 'collected' => 0, 'outstanding' => 0];

        $this->load->view('dashboard/layouts/master', [
            'title' => 'Finance Reports',
            'page_title' => 'Finance Reports',
            'page_subtitle' => 'Review posted collections and current outstanding fee balances.',
            'breadcrumb' => ['Reports', 'Finance'],
            'content' => 'finance/reports/index',
            'page_scripts' => ['assets/js/finance/reports.js'],
            'filters' => $filters,
            'years' => $years,
            'grades' => $grades,
            'sections' => $sections,
            'report' => $data,
            'filter_error' => $filters['_error']
        ]);
    }

    /** Review current unpaid balances and email a guardian reminder. */
    public function payment_reminders()
    {
        $this->requirePermission('finance.payments.manage');
        $schoolYears = $this->fee_configuration_model->get_school_years();
        $yearValues = array_map(function ($year) { return (string) $year->school_year; }, $schoolYears);
        $schoolYear = $this->resolve_school_year_filter($yearValues, 'school_year');
        $grades = $schoolYear !== '' ? $this->fee_configuration_model->get_grade_codes_by_year($schoolYear) : [];
        $gradeValues = array_map(function ($grade) { return (string) $grade->grade; }, $grades);
        $requestedGrade = trim((string) $this->input->get('grade', true));
        $grade = in_array($requestedGrade, $gradeValues, true) ? $requestedGrade : '';
        $this->load->library('Student_service');
        $sections = ($schoolYear !== '' && $grade !== '')
            ? $this->student_service->get_sections_by_year_and_grade($schoolYear, $grade)
            : [];
        $sectionValues = array_map(function ($section) { return (string) $section->section; }, $sections);
        $requestedSection = trim((string) $this->input->get('section', true));
        $section = in_array($requestedSection, $sectionValues, true) ? $requestedSection : '';
        $search = trim((string) $this->input->get('search', true));
        $rows = $schoolYear !== ''
            ? $this->payment_model->get_outstanding_enrollments($schoolYear, $grade, $section, $search)
            : [];
        $totalBalance = 0.0;
        foreach ($rows as $row) $totalBalance += (float) $row->outstanding_balance;

        $this->load->view('dashboard/layouts/master', [
            'title' => 'Payment Reminders',
            'page_title' => 'Payment Reminders',
            'page_subtitle' => 'Review unpaid student fee items and email a reminder to a saved guardian contact.',
            'breadcrumb' => ['Finance', 'Payment Reminders'],
            'content' => 'finance/payment_reminders/index',
            'school_years' => $schoolYears,
            'school_year' => $schoolYear,
            'grades' => $grades,
            'grade' => $grade,
            'sections' => $sections,
            'section' => $section,
            'search' => $search,
            'students' => $rows,
            'total_balance' => $totalBalance,
            'success_message' => $this->session->flashdata('success'),
            'error_message' => $this->session->flashdata('error')
        ]);
    }

    public function email_payment_reminder($enrollmentId)
    {
        $this->requirePermission('finance.payments.manage');
        if ($this->input->method(true) !== 'POST') { show_404(); return; }

        $schoolYear = trim((string) $this->input->post('school_year', true));
        $schoolYears = array_map(function ($year) { return (string) $year->school_year; }, $this->fee_configuration_model->get_school_years());
        $grade = trim((string) $this->input->post('grade', true));
        $section = trim((string) $this->input->post('section', true));
        $search = trim((string) $this->input->post('search', true));
        $redirect = 'finance/payment-reminders?' . http_build_query([
            'school_year' => in_array($schoolYear, $schoolYears, true) ? $schoolYear : '',
            'grade' => $grade, 'section' => $section, 'search' => $search
        ]);
        if (!in_array($schoolYear, $schoolYears, true) || (int) $enrollmentId < 1) {
            $this->session->set_flashdata('error', 'Choose a valid school year and outstanding student enrollment.');
            return redirect($redirect);
        }

        // Recheck the enrollment and balance at send time; never trust a posted amount or email.
        $eligible = $this->payment_model->get_outstanding_enrollments($schoolYear, '', '', '', (int) $enrollmentId);
        if (!$eligible) {
            $this->session->set_flashdata('error', 'This enrollment no longer has an outstanding balance. Refresh the list.');
            return redirect($redirect);
        }
        $student = $eligible[0];
        $guardian = null;
        foreach ($this->payment_model->get_guardians_for_reminder((int) $student->student_id) as $contact) {
            if (filter_var(trim((string) $contact->email), FILTER_VALIDATE_EMAIL)) { $guardian = $contact; break; }
        }
        if (!$guardian) {
            $this->session->set_flashdata('error', 'No valid guardian email is saved for this student. Update the guardian contact before sending a reminder.');
            return redirect($redirect);
        }

        $feeItems = $this->payment_model->get_fee_items_for_reminder((int) $enrollmentId);
        if (!$feeItems) {
            $this->session->set_flashdata('error', 'This enrollment no longer has unpaid fee items. Refresh the list.');
            return redirect($redirect);
        }
        $balance = 0.0;
        $itemRows = '';
        $categoryCounts = [];
        foreach ($feeItems as $item) {
            $categoryKey = strtolower(trim((string) $item->fee_category));
            $categoryCounts[$categoryKey] = ($categoryCounts[$categoryKey] ?? 0) + 1;
        }
        $categoryShown = [];
        $today = date('Y-m-d');
        foreach ($feeItems as $item) {
            $itemBalance = (float) $item->balance;
            $balance += $itemBalance;
            $dueDate = trim((string) $item->payment_date);
            if ($itemBalance <= 0) {
                $status = 'Paid';
                $statusColor = '#198754';
            } elseif ($dueDate !== '' && $dueDate < $today) {
                $status = 'Overdue';
                $statusColor = '#dc3545';
            } elseif ($dueDate !== '') {
                $status = 'Upcoming';
                $statusColor = '#b58100';
            } else {
                $status = 'No due date';
                $statusColor = '#6c757d';
            }

            $categoryKey = strtolower(trim((string) $item->fee_category));
            $categoryCell = '';
            if (empty($categoryShown[$categoryKey])) {
                $categoryShown[$categoryKey] = true;
                $categoryCell = '<td rowspan="' . (int) $categoryCounts[$categoryKey] . '" style="vertical-align:middle;font-weight:600;background:#f4f7fb">'
                    . html_escape(ucwords(str_replace('_', ' ', $item->fee_category))) . '</td>';
            }
            $itemRows .= '<tr>' . $categoryCell
                . '<td>' . html_escape($item->payment_label) . '</td>'
                . '<td>' . ($dueDate !== '' ? html_escape($dueDate) : '—') . '</td>'
                . '<td><span style="display:inline-block;padding:3px 8px;border-radius:10px;color:#fff;background:' . $statusColor . '">' . html_escape($status) . '</span></td>'
                . '<td style="text-align:right">PHP ' . number_format($itemBalance, 2) . '</td></tr>';
        }
        $studentName = trim(implode(' ', array_filter([$student->first_name, $student->middle_name, $student->last_name, $student->suffix])));
        $guardianName = trim(implode(' ', array_filter([$guardian->first_name, $guardian->last_name])));
        $body = '<p>Dear ' . html_escape($guardianName !== '' ? $guardianName : 'Parent/Guardian') . ',</p>'
            . '<p>This is a friendly reminder that our records show an outstanding balance for <strong>' . html_escape($studentName) . '</strong>'
            . ' (student no. ' . html_escape($student->student_no ?: 'not recorded') . ') for school year ' . html_escape($schoolYear) . '.</p>'
            . '<p style="font-size:13px;color:#555">Paid items are included for reference. Outstanding balance includes unpaid and partially paid items only.</p>'
            . '<table cellpadding="7" cellspacing="0" border="1" style="border-collapse:collapse;width:100%"><thead style="background:#edf2f7"><tr><th>Category</th><th>Fee item</th><th>Due date</th><th>Status</th><th>Balance</th></tr></thead><tbody>' . $itemRows . '</tbody>'
            . '<tfoot><tr><th colspan="4" style="text-align:right">Total outstanding balance</th><th style="text-align:right">PHP ' . number_format($balance, 2) . '</th></tr></tfoot></table>'
            . '<p>If you have already made this payment, please disregard this reminder or contact the school office so we can verify our records. For questions about the balance, please contact the school office.</p>'
            . '<p>Regards,<br>Precious Little Lights Academy</p>';
        $sent = $this->mail_service->send($guardian->email, 'Friendly payment reminder - ' . $studentName, $body);
        if (empty($sent['status'])) {
            log_message('error', 'Finance payment reminder email failed for enrollment #' . (int) $enrollmentId . '.');
            $this->session->set_flashdata('error', 'The reminder could not be sent. Check the email delivery settings or try again later.');
            return redirect($redirect);
        }

        $this->audit_log_service->log('Finance', 'PAYMENT_REMINDER_SENT', (int) $enrollmentId,
            'Sent a payment reminder to the guardian of ' . $studentName . ' (student no. ' . ($student->student_no ?: 'not recorded') . ') for school year ' . $schoolYear . '.',
            ['student_id' => (int) $student->student_id, 'enrollment_id' => (int) $enrollmentId, 'school_year' => $schoolYear, 'recipient_email' => $guardian->email, 'balance' => number_format($balance, 2, '.', '')]);
        $this->session->set_flashdata('success', 'Payment reminder sent to ' . $guardian->email . '.');
        return redirect($redirect);
    }

    /** Export the filtered finance summary as spreadsheet-safe CSV. */
    public function download_reports_csv()
    {
        $this->requirePermission('finance.reports.view');
        $filters = $this->finance_report_filters();
        if ($filters['_error'] !== '') {
            $this->session->set_flashdata('error', $filters['_error']);
            return redirect('finance/reports');
        }

        $report = $this->finance_report_model->get_report($filters);
        $filename = 'finance-report-' . date('Ymd-His') . '.csv';
        $this->output->set_header('Content-Type: text/csv; charset=UTF-8');
        $this->output->set_header('Content-Disposition: attachment; filename="' . $filename . '"');
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $this->output->set_header('Pragma: no-cache');
        $this->output->set_output($this->finance_report_csv($report['rows']));
    }

    private function finance_report_filters()
    {
        $filterError = '';
        $filters = [
            'school_year' => $this->resolve_school_year_filter(array_map(function ($year) { return (string) $year->school_year; }, $this->fee_configuration_model->get_school_years()), 'school_year'),
            'grade' => trim((string) $this->input->get('grade', true)),
            'section' => trim((string) $this->input->get('section', true)),
            'date_from' => trim((string) $this->input->get('date_from', true)),
            'date_to' => trim((string) $this->input->get('date_to', true)),
            '_error' => ''
        ];
        foreach (['date_from', 'date_to'] as $key) {
            if ($filters[$key] !== '' && !$this->is_iso_date($filters[$key])) {
                $filterError = 'Enter valid collection dates in YYYY-MM-DD format.';
                $filters[$key] = '';
            }
        }
        if ($filters['date_from'] !== '' && $filters['date_to'] !== ''
            && $filters['date_from'] > $filters['date_to']) {
            $filterError = 'The collection start date must be on or before the end date.';
            $filters['date_from'] = '';
            $filters['date_to'] = '';
        }
        $filters['_error'] = $filterError;
        return $filters;
    }

    private function is_iso_date($value)
    {
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value;
    }

    private function finance_report_csv(array $rows)
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, ['School year', 'Grade', 'Section', 'Assessed (PHP)', 'Collected in date range (PHP)', 'Outstanding balance (PHP)']);
        foreach ($rows as $row) {
            fputcsv($stream, [
                $this->spreadsheet_safe_value($row->school_year),
                $this->spreadsheet_safe_value($row->grade),
                $this->spreadsheet_safe_value($row->section),
                number_format((float) $row->assessed, 2, '.', ''),
                number_format((float) $row->collected, 2, '.', ''),
                number_format((float) $row->outstanding, 2, '.', '')
            ]);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        return $csv;
    }

    private function spreadsheet_safe_value($value)
    {
        $value = (string) $value;
        return preg_match('/^[\\s]*[=+@\\-]/u', $value) ? "'" . $value : $value;
    }

    public function edit_configuration($configuration_id)
    {
        $this->requirePermission('finance.fees.manage');
        $configuration = $this->fee_configuration_model->get_configuration_by_id((int) $configuration_id);
        if (!$configuration) { show_404(); return; }
        if ($this->input->method() === 'post') {
            $saved = $this->fee_configuration_model->update_configuration_schedule((int) $configuration_id, [
                'status' => $this->input->post('status', true),
                'fees' => $this->input->post('fees'),
                'uniforms' => $this->input->post('uniforms')
            ]);
            if ($saved) {
                $this->audit_log_service->log('Finance', 'UPDATED', (int) $configuration_id,
                    'Updated fee configuration for ' . $configuration->school_year . ', ' . $configuration->grade_code . '.',
                    ['school_year' => $configuration->school_year, 'grade' => $configuration->grade_code, 'payment_mode' => $configuration->payment_mode, 'status' => $this->input->post('status', true)]);
            }
            $this->session->set_flashdata($saved ? 'success' : 'error', $saved
                ? 'Fee configuration updated.'
                : 'The configuration could not be updated. Check the submitted fee values.');
            return redirect('finance/view/' . (int) $configuration_id);
        }
        $this->load->view('dashboard/layouts/master', [
            'title' => 'Edit Fee Configuration',
            'page_title' => 'Edit Fee Configuration',
            'page_subtitle' => 'Update the fee schedule for this school year and grade.',
            'breadcrumb' => ['Finance', 'Fee Configurations', 'Edit'],
            'content' => 'finance/configurations/edit',
            'configuration' => $configuration,
            'fees' => $this->fee_configuration_model->get_editable_fees($configuration)
        ]);
    }

    public function duplicate_school_year()
    {
        $this->requirePermission('finance.fees.manage');
        if ($this->input->method() !== 'post') { show_404(); return; }
        $source_year = trim((string) $this->input->post('source_school_year', true));
        $target_year = trim((string) $this->input->post('target_school_year', true));
        $configuration_status = trim((string) $this->input->post('configuration_status', true));
        if (!preg_match('/^\d{4}-\d{4}$/', $source_year) || !preg_match('/^\d{4}-\d{4}$/', $target_year)) {
            $result = ['ok' => false, 'message' => 'Choose valid source and target school years.'];
        } else {
            $result = $this->fee_configuration_model->duplicate_school_year($source_year, $target_year, $configuration_status);
        }
        $this->session->set_flashdata($result['ok'] ? 'success' : 'error', $result['message']);
        if ($result['ok']) $this->audit_log_service->log('Finance', 'SCHOOL_YEAR_DUPLICATED', null, 'Duplicated fee configurations to school year ' . $target_year . '.', ['source_school_year' => $source_year, 'target_school_year' => $target_year, 'status' => $configuration_status]);
        return redirect('finance?school_year=' . rawurlencode($result['ok'] ? $target_year : $source_year));
    }

    public function delete_school_year()
    {
        $this->requirePermission('finance.fees.manage');
        if ($this->input->method() !== 'post') { show_404(); return; }
        $school_year = trim((string) $this->input->post('school_year', true));
        if ($this->input->post('confirm_delete') !== '1') {
            $result = ['ok' => false, 'message' => 'Confirm the deletion before continuing.'];
        } elseif (!preg_match('/^\d{4}-\d{4}$/', $school_year)) {
            $result = ['ok' => false, 'message' => 'Choose a valid school year.'];
        } else {
            $result = $this->fee_configuration_model->delete_draft_school_year($school_year);
        }
        $this->session->set_flashdata($result['ok'] ? 'success' : 'error', $result['message']);
        if ($result['ok']) $this->audit_log_service->log('Finance', 'SCHOOL_YEAR_DELETED', null, 'Deleted draft fee configurations for school year ' . $school_year . '.', ['school_year' => $school_year]);
        return redirect('finance' . ($result['ok'] ? '' : '?school_year=' . rawurlencode($school_year)));
    }

    public function update_school_year_status()
    {
        $this->requirePermission('finance.fees.manage');
        if ($this->input->method() !== 'post') { show_404(); return; }
        $school_year = trim((string) $this->input->post('school_year', true));
        $status = trim((string) $this->input->post('status', true));
        if (!preg_match('/^\d{4}-\d{4}$/', $school_year)) {
            $result = ['ok' => false, 'message' => 'Choose a valid school year.'];
        } else {
            $result = $this->fee_configuration_model->update_school_year_status($school_year, $status);
        }
        $this->session->set_flashdata($result['ok'] ? 'success' : 'error', $result['message']);
        if ($result['ok']) $this->audit_log_service->log('Finance', 'SCHOOL_YEAR_STATUS_CHANGED', null, 'Changed fee configuration status for school year ' . $school_year . ' to ' . $status . '.', ['school_year' => $school_year, 'status' => $status]);
        return redirect('finance?school_year=' . rawurlencode($school_year));
    }

    public function view($configuration_id)
    {
        $this->requirePermission('finance.fees.manage');
        $configuration = $this->fee_configuration_model
            ->get_configuration_by_id((int) $configuration_id);

        if (!$configuration) {
            show_404();
            return;
        }

        $this->load->view('dashboard/layouts/master', [
            'title' => 'Fee Configuration Details',
            'page_title' => 'Fee Configuration Details',
            'page_subtitle' => 'Review the fee schedule for this configuration.',
            'breadcrumb' => ['Finance', 'Fee Configurations', 'Details'],
            'content' => 'finance/configurations/view',
            'configuration' => $configuration,
            'fees' => $this->fee_configuration_model->get_complete_fees(
                $configuration->school_year,
                $configuration->grade_code,
                $configuration->payment_mode
            )
        ]);
    }

    /** Search unpaid assessed charges and record a finance payment. */
    public function payments()
    {
        $this->requirePermission('finance.payments.manage');
        $search = trim((string) $this->input->get('search', true));
        $student_id = (int) $this->input->get('student_id');
        $school_years = $this->fee_configuration_model->get_school_years();
        $school_year_values = array_map(function ($year) {
            return (string) $year->school_year;
        }, $school_years);
        $academic_year = $this->resolve_school_year_filter($school_year_values, 'academic_year');
        $grade_levels = $academic_year !== ''
            ? $this->fee_configuration_model->get_grade_codes_by_year($academic_year)
            : [];
        $grade_options_by_year = [];
        foreach ($school_years as $school_year_option) {
            $year_value = (string) $school_year_option->school_year;
            $year_grades = $year_value === $academic_year
                ? $grade_levels
                : $this->fee_configuration_model->get_grade_codes_by_year($year_value);
            $grade_options_by_year[$year_value] = array_map(function ($grade) {
                return (string) $grade->grade;
            }, $year_grades);
        }
        $grade_values = array_map(function ($grade) {
            return (string) $grade->grade;
        }, $grade_levels);
        $requested_grade = trim((string) $this->input->get('grade_level', true));
        $grade_level = in_array($requested_grade, $grade_values, true)
            ? $requested_grade
            : '';
        $this->load->library('Student_service');
        $sections = ($academic_year !== '' && $grade_level !== '')
            ? $this->student_service->get_sections_by_year_and_grade($academic_year, $grade_level)
            : [];
        $section_values = array_map(function ($section) {
            return (string) $section->section;
        }, $sections);
        $requested_section = trim((string) $this->input->get('section', true));
        $section = in_array($requested_section, $section_values, true)
            ? $requested_section
            : '';
        $queryFilters = $this->input->get(null, true);
        $explicitYearFilter = is_array($queryFilters) && !empty($queryFilters['academic_year']);
        $has_search = $search !== '' || $student_id > 0 || $grade_level !== '' || $section !== '' || $explicitYearFilter;

        if ($this->input->method() === 'post') {
            $this->load->library('Payment_service');
            $result = $this->payment_service->record_payment(
                [
                    'enrollment_fee_id' => $this->input->post('enrollment_fee_id'),
                    'student_id' => $this->input->post('student_id'),
                    'amount_paid' => $this->input->post('amount_paid'),
                    'payment_method' => $this->input->post('payment_method'),
                    'reference_number' => $this->input->post('reference_number')
                ],
                $this->session->userdata('user_id')
            );

            $this->session->set_flashdata(
                $result['ok'] ? 'success' : 'error',
                $result['message']
            );
            if ($result['ok']) {
                $amount = number_format((float) $this->input->post('amount_paid'), 2, '.', '');
                $this->audit_log_service->log(
                    'Finance', 'PAYMENT_RECORDED', (int) $result['payment_id'],
                    'Recorded PHP ' . $amount . ' payment for student #' . (int) $this->input->post('student_id') . '.',
                    ['student_id' => (int) $this->input->post('student_id'), 'enrollment_fee_id' => (int) $this->input->post('enrollment_fee_id'), 'amount' => $amount, 'payment_method' => trim((string) $this->input->post('payment_method', true))]
                );
            }

            $search = trim((string) $this->input->post('search', true));
            $student_id = (int) $this->input->post('student_id');
            $requested_year = trim((string) $this->input->post('academic_year', true));
            $academic_year = in_array($requested_year, $school_year_values, true)
                ? $requested_year
                : '';
            $requested_grade = trim((string) $this->input->post('grade_level', true));
            $available_grades = $academic_year !== ''
                ? $this->fee_configuration_model->get_grade_codes_by_year($academic_year)
                : [];
            $available_grade_values = array_map(function ($grade) {
                return (string) $grade->grade;
            }, $available_grades);
            $grade_level = in_array($requested_grade, $available_grade_values, true)
                ? $requested_grade
                : '';
            $requested_section = trim((string) $this->input->post('section', true));
            $available_sections = ($academic_year !== '' && $grade_level !== '')
                ? $this->student_service->get_sections_by_year_and_grade($academic_year, $grade_level)
                : [];
            $available_section_values = array_map(function ($section_record) {
                return (string) $section_record->section;
            }, $available_sections);
            $section = in_array($requested_section, $available_section_values, true)
                ? $requested_section
                : '';
            return redirect('finance/payments?' . http_build_query([
                'search' => $search,
                'student_id' => $student_id,
                'academic_year' => $academic_year,
                'grade_level' => $grade_level,
                'section' => $section
            ]));
        }

        $this->load->library('Payment_service');
        $selected_student = ($has_search && $student_id > 0)
            ? $this->payment_model->get_student_payment_summary($student_id, $academic_year)
            : null;
        $students = ($has_search && $student_id === 0)
            ? $this->payment_model->search_students_for_payments($search, $academic_year, $grade_level, $section)
            : [];
        $payment_history = $selected_student
            ? $this->payment_model->get_payment_history_by_student($student_id, $academic_year)
            : [];
        $payment_ids = array_map(function ($payment) { return (int) $payment->id; }, $payment_history);

        $this->load->view('dashboard/layouts/master', [
            'title' => 'Record Payments',
            'page_title' => 'Record Payments',
            'page_subtitle' => 'Post payments against saved enrollment fee assessments.',
            'breadcrumb' => ['Finance', 'Payments'],
            'content' => 'finance/payments/index',
            'search' => $search,
            'academic_year' => $academic_year,
            'school_years' => $school_years,
            'grade_level' => $grade_level,
            'grade_levels' => $grade_levels,
            'grade_options_by_year' => $grade_options_by_year,
            'section' => $section,
            'sections' => $sections,
            'has_search' => $has_search,
            'students' => $students,
            'selected_student' => $selected_student,
            'fee_balances' => $selected_student
                ? $this->payment_model->get_fee_items_by_student($student_id, $academic_year)
                : [],
            'payment_history' => $payment_history,
            'payment_audit' => $this->payment_model->get_payment_audit_by_payment_ids($payment_ids),
            'student_id' => $student_id,
            'page_scripts' => ['assets/js/finance/finance.js?v=20260929'],
            'payment_methods' => $this->payment_service->get_payment_methods()
        ]);
    }

    public function void_payment()
    {
        $this->requirePermission('finance.payments.manage');
        if ($this->input->method() !== 'post') { show_404(); return; }
        $this->load->library('Payment_service');
        $student_id = (int) $this->input->post('student_id');
        $result = $this->payment_service->void_payment(
            $this->input->post('payment_id'),
            $student_id,
            $this->input->post('reason'),
            $this->session->userdata('user_id')
        );
        if ($result['ok']) {
            $this->audit_log_service->log('Finance', 'PAYMENT_VOIDED', (int) $this->input->post('payment_id'), 'Voided payment for student #' . $student_id . '.', ['student_id' => $student_id, 'reason' => trim((string) $this->input->post('reason', true))]);
        }
        $this->session->set_flashdata($result['ok'] ? 'success' : 'error', $result['message']);
        return $this->redirect_to_payment_student($student_id);
    }

    public function correct_payment()
    {
        $this->requirePermission('finance.payments.manage');
        if ($this->input->method() !== 'post') { show_404(); return; }
        $this->load->library('Payment_service');
        $student_id = (int) $this->input->post('student_id');
        $result = $this->payment_service->correct_payment_details(
            $this->input->post('payment_id'),
            $student_id,
            [
                'payment_method' => $this->input->post('payment_method'),
                'reference_number' => $this->input->post('reference_number'),
                'reason' => $this->input->post('reason')
            ],
            $this->session->userdata('user_id')
        );
        if ($result['ok']) {
            $this->audit_log_service->log('Finance', 'PAYMENT_CORRECTED', (int) $this->input->post('payment_id'), 'Corrected payment details for student #' . $student_id . '.', ['student_id' => $student_id, 'payment_method' => trim((string) $this->input->post('payment_method', true)), 'reason' => trim((string) $this->input->post('reason', true))]);
        }
        $this->session->set_flashdata($result['ok'] ? 'success' : 'error', $result['message']);
        return $this->redirect_to_payment_student($student_id);
    }

    private function redirect_to_payment_student($student_id)
    {
        return redirect('finance/payments?' . http_build_query([
            'search' => trim((string) $this->input->post('search', true)),
            'student_id' => (int) $student_id,
            'academic_year' => trim((string) $this->input->post('academic_year', true)),
            'grade_level' => trim((string) $this->input->post('grade_level', true)),
            'section' => trim((string) $this->input->post('section', true))
        ]));
    }

    /** Download the selected student's payment statement as a PDF. */
    public function payment_statement($student_id, $display = 'attachment')
    {
        $this->requirePermission('finance.payments.manage');
        $academic_year = $this->normalize_payment_school_year($this->input->get('academic_year', true));
        $statement = $this->build_payment_statement((int) $student_id, $academic_year);
        if (!$statement) {
            show_404();
            return;
        }
        $this->load->library('Payment_statement_pdf');
        $pdf = $this->payment_statement_pdf->generate(
            $statement['student'],
            $statement['payments'],
            $statement['primary_guardian'],
            $this->payment_statement_signer()
        );
        $filename = $display === 'inline'
            ? 'Payment Record View.pdf'
            : $this->payment_statement_filename($statement['student']);
        $this->output
            ->set_content_type('application/pdf')
            ->set_header('Content-Disposition: ' . ($display === 'inline' ? 'inline' : 'attachment') . '; filename="' . $filename . '"')
            ->set_output($pdf);
    }

    /** Email the generated payment statement to the student's primary guardian. */
    public function email_payment_statement($student_id)
    {
        $this->requirePermission('finance.payments.manage');
        if ($this->input->method() !== 'post') {
            show_404();
            return;
        }

        $academic_year = $this->normalize_payment_school_year($this->input->post('academic_year', true));
        $statement = $this->build_payment_statement((int) $student_id, $academic_year);
        if (!$statement) {
            show_404();
            return;
        }

        if (!$statement['payments']) {
            $this->session->set_flashdata('error', 'There are no payment records to email yet.');
            return redirect('finance/payments?' . http_build_query([
                'search' => $this->input->post('search', true),
                'student_id' => (int) $student_id,
                'academic_year' => $academic_year,
                'grade_level' => $this->input->post('grade_level', true),
                'section' => $this->input->post('section', true)
            ]));
        }

        $guardian = $statement['guardian'];
        if (!$guardian || !filter_var($guardian->email, FILTER_VALIDATE_EMAIL)) {
            $this->session->set_flashdata('error', 'No valid primary guardian email is saved for this student.');
            return redirect('finance/payments?' . http_build_query([
                'search' => $this->input->post('search', true),
                'student_id' => (int) $student_id,
                'academic_year' => $academic_year,
                'grade_level' => $this->input->post('grade_level', true),
                'section' => $this->input->post('section', true)
            ]));
        }

        $this->load->library('Payment_statement_pdf');
        $pdf = $this->payment_statement_pdf->generate(
            $statement['student'],
            $statement['payments'],
            $statement['primary_guardian'],
            $this->payment_statement_signer()
        );
        $student_name = trim($statement['student']->first_name . ' ' . $statement['student']->last_name);
        $filename = $this->payment_statement_filename($statement['student']);
        $sent = $this->mail_service->sendWithAttachment(
            $guardian->email,
            'Payment history - ' . $student_name,
            '<p>Dear ' . html_escape(trim($guardian->first_name . ' ' . $guardian->last_name)) . ',</p>'
                . '<p>Attached is the payment history statement for ' . html_escape($student_name) . '.</p>'
                . '<p>Regards,<br>Precious Little Lights Academy</p>',
            $pdf,
            $filename
        );

        if (!$sent['status']) {
            log_message('error', 'Payment statement email failed: ' . ($sent['message'] ?? 'Unknown mail server error.'));
        }

        $this->session->set_flashdata(
            $sent['status'] ? 'success' : 'error',
            $sent['status']
                ? 'Payment history PDF sent to ' . $guardian->email . '.'
                : 'The email could not be sent: ' . ($sent['message'] ?? 'Unknown mail server error.')
        );
        return redirect('finance/payments?' . http_build_query([
            'search' => $this->input->post('search', true),
            'student_id' => (int) $student_id,
            'academic_year' => $academic_year,
            'grade_level' => $this->input->post('grade_level', true),
            'section' => $this->input->post('section', true)
        ]));
    }

    private function build_payment_statement($student_id, $academic_year = null)
    {
        $student = $this->payment_model->get_student_payment_summary($student_id, $academic_year);
        if (!$student) {
            return null;
        }

        $payments = $this->payment_model->get_payment_history_by_student($student_id, $academic_year);
        $payments = array_reverse($payments);

        return [
            'student' => $student,
            'guardian' => $this->payment_model->get_statement_guardian($student_id),
            'primary_guardian' => $this->payment_model->get_primary_guardian($student_id),
            'payments' => $payments
        ];
    }

    private function payment_statement_signer()
    {
        $user = $this->current_user;
        $name = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
        if ($name === '') {
            $name = trim((string) ($user->username ?? ''));
        }

        $role = strtoupper((string) ($user->role_name ?? 'AUTHORIZED FINANCE STAFF'));

        return [
            'name' => $name !== '' ? $name : 'Authorized school representative',
            'role' => $role
        ];
    }

    private function payment_statement_filename($student)
    {
        $student_name = trim(implode(' ', array_filter([
            $student->first_name ?? '',
            $student->middle_name ?? '',
            $student->last_name ?? '',
            $student->suffix ?? ''
        ])));
        if (function_exists('iconv')) {
            $ascii_name = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $student_name);
            if ($ascii_name !== false) {
                $student_name = $ascii_name;
            }
        }

        $student_name = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $student_name), '-');
        return ($student_name ?: 'Student') . '-' . date('Y-m-d') . '.pdf';
    }

    private function normalize_payment_school_year($requested_year)
    {
        $requested_year = trim((string) $requested_year);
        if ($requested_year === '') {
            return null;
        }

        foreach ($this->fee_configuration_model->get_school_years() as $year) {
            if ((string) $year->school_year === $requested_year) {
                return $requested_year;
            }
        }

        return null;
    }
}
