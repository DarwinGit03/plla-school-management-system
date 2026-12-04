<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|	example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|	https://codeigniter.com/userguide3/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There are three reserved routes:
|
|	$route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|	$route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router which controller/method to use if those
| provided in the URL cannot be matched to a valid route.
|
|	$route['translate_uri_dashes'] = FALSE;
|
| This is not exactly a route, but allows you to automatically route
| controller and method names that contain dashes. '-' isn't a valid
| class or method name character, so it requires translation.
| When you set this option to TRUE, it will replace ALL dashes in the
| controller and method URI segments.
|
| Examples:	my-controller/index	-> my_controller/index
|		my-controller/my-method	-> my_controller/my_method
*/
// $route['default_controller'] = 'welcome';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

//set in controllers

$route['default_controller'] = 'auth'; //pages
$route['login'] = 'auth';//pages
$route['auth/login'] = 'auth/login';
$route['logout'] = 'auth/logout';
$route['forgot-password'] = 'auth/forgot_password'; //pages
$route['verify-otp-page'] = 'auth/verify_otp_page'; //pages
$route['auth/verify_otp'] = 'auth/verify_otp';

$route['reset-password'] = 'auth/reset_password'; //pages
$route['reset-password-page'] = 'auth/reset_password_page'; //pages

$route['send-otp'] = 'auth/send_otp';
$route['check-otp'] = 'auth/check_otp';
$route['auth/save_password'] = 'auth/save_password';


$route['dashboard'] = 'dashboard/index';
$route['events'] = 'events/index';
$route['events/save'] = 'events/save';
$route['events/cancel/(:num)'] = 'events/cancel/$1';
$route['events/edit/(:num)'] = 'events/edit/$1';
$route['students'] = 'students/index';
$route['students/enroll'] = 'students/enroll';
$route['students/enroll/(:num)'] = 'students/enroll_student/$1';
$route['students/section-assignments'] = 'section_assignments/index';
$route['students/section-assignments/assign'] = 'section_assignments/assign';
$route['teachers'] = 'teachers/index';
$route['teachers/create'] = 'teachers/create';
$route['teachers/edit/(:num)'] = 'teachers/edit/$1';
$route['teachers/salary/(:num)'] = 'teachers/salary/$1';
$route['teachers/save'] = 'teachers/save';
$route['teachers/salary/save'] = 'teachers/save_salary';
$route['teachers/change-status'] = 'teachers/change_status';
$route['payroll'] = 'payroll/index';
$route['payroll/settings'] = 'payroll/deduction_settings';
$route['payroll/settings/save'] = 'payroll/save_deduction_settings';
$route['payroll/create-period'] = 'payroll/create_period';
$route['payroll/period/(:num)'] = 'payroll/period/$1';
$route['payroll/summary/(:num)'] = 'payroll/download_summary/$1';
$route['payroll/teacher/(:num)'] = 'payroll/teacher_history/$1';
$route['payroll/deductions/add'] = 'payroll/add_deduction';
$route['payroll/payable-days'] = 'payroll/set_payable_days';
$route['payroll/deductions/delete'] = 'payroll/delete_deduction';
$route['payroll/finalize'] = 'payroll/finalize';
$route['payroll/mark-paid'] = 'payroll/mark_paid';
$route['payroll/payslip/(:num)/email'] = 'payroll/email_payslip/$1';
$route['payroll/payslip/(:num)'] = 'payroll/payslip/$1';
$route['my-payroll'] = 'my_payroll/index';
$route['my-payroll/profile'] = 'my_payroll/update_profile';
$route['my-payroll/password'] = 'my_payroll/update_password';
$route['my-payroll/payslip/(:num)/email'] = 'my_payroll/email_payslip/$1';
$route['my-payroll/payslip/(:num)'] = 'my_payroll/payslip/$1';
$route['academic/sections'] = 'sections/index';
$route['academic/sections/grades'] = 'sections/grades';
$route['academic/sections/save'] = 'sections/save';
$route['academic/sections/status'] = 'sections/change_status';
$route['academic/subjects'] = 'subjects/index';
$route['academic/subjects/save'] = 'subjects/save_subject';
$route['academic/subjects/status'] = 'subjects/subject_status';
$route['academic/subjects/assign'] = 'subjects/assign';
$route['academic/subjects/assignment-status'] = 'subjects/assignment_status';
$route['my-classes'] = 'my_classes/index';
$route['my-classes/(:num)/attendance'] = 'my_classes/attendance/$1';
$route['my-classes/(:num)/attendance/save'] = 'my_classes/save_attendance/$1';
$route['my-classes/(:num)/grades'] = 'my_classes/save_grade/$1';
$route['my-classes/(:num)'] = 'my_classes/roster/$1';
$route['academic/review'] = 'academic_records/review';
$route['academic/review/grade'] = 'academic_records/grade_decision';
$route['academic/review/correction'] = 'academic_records/correction_decision';
$route['academic/report-cards'] = 'academic_records/report_cards';
$route['academic/report-cards/(:num)/print'] = 'academic_records/report_card/$1/1';
$route['academic/report-cards/(:num)'] = 'academic_records/report_card/$1';
$route['academic/promotions'] = 'academic_records/promotions';
$route['academic/promotions/save'] = 'academic_records/save_promotion';
$route['finance/payments'] = 'finance/payments';
$route['finance/payment-reminders'] = 'finance/payment_reminders';
$route['finance/payment-reminders/email/(:num)'] = 'finance/email_payment_reminder/$1';
$route['finance/reports'] = 'finance/reports';
$route['finance/reports/csv'] = 'finance/download_reports_csv';
$route['finance/payments/void'] = 'finance/void_payment';
$route['finance/payments/correct'] = 'finance/correct_payment';
$route['finance/configuration/edit/(:num)'] = 'finance/edit_configuration/$1';
$route['finance/configuration/duplicate-year'] = 'finance/duplicate_school_year';
$route['finance/configuration/delete-year'] = 'finance/delete_school_year';
$route['finance/configuration/update-year-status'] = 'finance/update_school_year_status';
$route['finance/payments/statement/(:num)'] = 'finance/payment_statement/$1';
$route['finance/payments/payment-record-view/(:num)'] = 'finance/payment_statement/$1/inline';
$route['finance/payments/email-statement/(:num)'] = 'finance/email_payment_statement/$1';
$route['parents/payment-history'] = 'parents/payment_history';
$route['parent-portal'] = 'parents/index';
$route['parent-portal/child/(:num)'] = 'parents/child/$1';
$route['parent-portal/login'] = 'parents/login';
$route['parent-portal/request-code'] = 'parents/request_code';
$route['parent-portal/verify-code'] = 'parents/verify_code';
$route['parent-portal/payments'] = 'parents/payment_history';
$route['parent-portal/logout'] = 'parents/logout';
$route['admin'] = 'administration/index';
$route['admin/users'] = 'administration/users';
$route['admin/users/create'] = 'administration/user_create';
$route['admin/users/save'] = 'administration/save_user';
$route['admin/users/(:num)/access'] = 'administration/user_access/$1';
$route['admin/users/(:num)/access/save'] = 'administration/save_user_access/$1';
$route['admin/roles'] = 'administration/roles';
$route['admin/roles/create'] = 'administration/role_create';
$route['admin/roles/save'] = 'administration/save_role';
$route['admin/roles/(:num)/edit'] = 'administration/role_edit/$1';
$route['admin/audit-logs'] = 'administration/audit_logs';
$route['admin/settings'] = 'administration/settings';
$route['settings'] = 'administration/settings';

//security
$route['keep-alive'] = 'auth/keepAlive';

$route['students/check-lrn'] = 'students/check_lrn';

//Student update status
$route['students/change-status/(:num)'] =
    'students/change_status/$1';
