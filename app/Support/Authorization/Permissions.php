<?php

namespace App\Support\Authorization;

final class Permissions
{
    private function __construct() {}

    /**
     * =========================
     * LEGACY (WEB - STABLE)
     * =========================
     */

    public const DASHBOARD_ADMIN = 'dashboard.admin.view';
    public const DASHBOARD_GURU = 'dashboard.guru.view';
    public const DASHBOARD_SANTRI = 'dashboard.santri.view';
    public const DASHBOARD_WALI = 'dashboard.wali.view';

    public const INVOICE_VIEW = 'invoice.view';
    public const INVOICE_VIEW_ALL = 'invoice.view_all';
    public const INVOICE_VIEW_NON_PENGURUS = 'invoice.view_non_pengurus';
    public const INVOICE_VIEW_PENGURUS_DIVISION = 'invoice.view_pengurus_division';
    public const INVOICE_CREATE = 'invoice.create';
    public const INVOICE_CANCEL = 'invoice.cancel';

    public const PAYMENT_VIEW = 'payment.view';
    public const PAYMENT_VERIFY = 'payment.verify';
    public const PAYMENT_REJECT = 'payment.reject';
    public const PAYMENT_REPORT_VIEW = 'payment.report.view';

    public const USER_MANAGEMENT_VIEW = 'user.management.view';
    public const USER_MANAGEMENT_EDIT = 'user.management.edit';

    public const LEAVE_PERMISSION_VIEW = 'leave_permission.view';
    public const LEAVE_PERMISSION_APPROVE = 'leave_permission.approve';

    public const AUDIT_LOG_VIEW_FINANCE = 'audit_log.view_finance';
    public const AUDIT_LOG_VIEW_AKADEMIK = 'audit_log.view_akademik';


    /**
     * =========================
     * NEW (FLUTTER / FUTURE SYSTEM)
     * =========================
     */

    // DASHBOARD
    public const DASHBOARD_VIEW = 'dashboard.view';

    // INVOICE
    public const INVOICE_VIEW_SELF = 'invoice.view.self';
    public const INVOICE_VIEW_CLASS = 'invoice.view.class';
    public const INVOICE_VIEW_ALL_NEW = 'invoice.view.all';

    public const INVOICE_UPDATE = 'invoice.update';

    // PAYMENT
    public const PAYMENT_VIEW_SELF = 'payment.view.self';
    public const PAYMENT_VIEW_ALL = 'payment.view.all';
    public const PAYMENT_CREATE = 'payment.create';

    // USER
    public const USER_VIEW = 'user.view';
    public const USER_CREATE = 'user.create';
    public const USER_UPDATE = 'user.update';
    public const USER_DELETE = 'user.delete';

    public const USER_ROLE_ASSIGN = 'user.role.assign';
    public const USER_PERMISSION_ASSIGN = 'user.permission.assign';

    // ACADEMIC
    public const ACADEMIC_VIEW = 'academic.view';

    // GRADES
    public const GRADE_VIEW = 'grade.view';
    public const GRADE_VIEW_SELF = 'grade.view.self';
    public const GRADE_VIEW_CLASS = 'grade.view.class';
    public const GRADE_VIEW_ALL = 'grade.view.all';

    public const GRADE_INPUT = 'grade.input';
    public const GRADE_UPDATE = 'grade.update';

    // ATTENDANCE
    public const ATTENDANCE_VIEW = 'attendance.view';
    public const ATTENDANCE_VIEW_SELF = 'attendance.view.self';
    public const ATTENDANCE_VIEW_CLASS = 'attendance.view.class';
    public const ATTENDANCE_VIEW_ALL = 'attendance.view.all';

    public const ATTENDANCE_INPUT = 'attendance.input';
    public const ATTENDANCE_UPDATE = 'attendance.update';

    // SCHEDULE
    public const SCHEDULE_VIEW = 'schedule.view';
    public const SCHEDULE_MANAGE = 'schedule.manage';

    // LEAVE (NEW)
    public const LEAVE_VIEW = 'leave.view';
    public const LEAVE_CREATE = 'leave.create';
    public const LEAVE_APPROVE = 'leave.approve';
    public const LEAVE_REJECT = 'leave.reject';

    // CLASS
    public const CLASS_VIEW = 'class.view';
    public const CLASS_MANAGE = 'class.manage';

    public const STUDENT_VIEW = 'student.view';
    public const STUDENT_VIEW_CLASS = 'student.view.class';
    public const STUDENT_VIEW_ALL = 'student.view.all';

    // AUDIT
    public const AUDIT_LOG_VIEW_ALL = 'audit_log.view.all';
}