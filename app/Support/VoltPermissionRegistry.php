<?php

declare(strict_types=1);

namespace App\Support;

use Spatie\Permission\Models\Role;

final class VoltPermissionRegistry
{
    /** @var list<string> */
    public const SYSTEM_ROLES = [
        'Super Admin',
        'Owner',
        'Branch Manager',
        'Sales Manager',
        'Receptionist',
        'Accountant',
        'Trainer',
        'Sales',
    ];

    /** @var list<string> */
    public const IMMUTABLE_ROLES = [
        'Super Admin',
    ];

    /** @var list<string> */
    public const CORE_ADMIN_ROLES = [
        'Super Admin',
        'Owner',
    ];

    /**
     * Full departmental catalog of every page, button, action, report tab, print, export, and data scope.
     *
     * @return list<array<string, mixed>>
     */
    public static function departments(): array
    {
        return [
            [
                'key' => 'overview',
                'icon' => 'heroicon-o-chart-pie',
                'title_ar' => 'القيادة والتقارير',
                'title_en' => 'Overview & Reports',
                'desc_ar' => 'لوحة التحكم التنفيذية، المؤشرات المالية، تبويبات التقارير، التصدير والطباعة.',
                'desc_en' => 'Executive dashboard, financial KPIs, report tabs, export, and printing.',
                'sections' => [
                    self::section(
                        key: 'dashboard',
                        icon: 'heroicon-o-home',
                        titleAr: 'لوحة التحكم الرئيسية',
                        titleEn: 'Executive Dashboard',
                        descAr: 'الوصول إلى المؤشرات اليومية والإحصائيات المالية ونطاق الفروع في لوحة التحكم.',
                        descEn: 'Access daily KPIs, financial metrics, and branch scope on the dashboard.',
                        risk: 'financial',
                        actions: [
                            self::act('dashboard.view', 'view', 'عرض لوحة التحكم', 'View Dashboard', 'فتح صفحة لوحة القيادة الرئيسية ومؤشرات التشغيل الأساسية.', 'Open the main dashboard with core operational metrics.'),
                            self::act('dashboard.view_financials', 'operate', 'عرض الأرقام المالية والأرباح', 'View Dashboard Financials', 'إظهار كروت المبيعات والمصروفات وصافي الربح وتوزيع وسائل الدفع.', 'Display sales, expenses, net profit, and payment breakdown cards.', 'financial', 'بيانات مالية حساسة لا يجب منحها للاستقبال أو المدربين.', 'Sensitive financial metrics; restrict from reception/trainers.'),
                            self::act('dashboard.view_all_branches', 'full', 'رؤية مؤشرات كل الفروع', 'All Branches Dashboard', 'السماح بالتبديل بين كافة الفروع وعرض الأرقام المجمعة للنظام.', 'Allow switching across all branches and viewing consolidated metrics.', 'critical', 'يكشف أداء وإيرادات جميع الفروع.', 'Exposes revenue and performance across every branch.'),
                        ],
                    ),
                    self::section(
                        key: 'reports',
                        icon: 'heroicon-o-chart-bar-square',
                        titleAr: 'التقارير والتحليلات',
                        titleEn: 'Reports & Analytics',
                        descAr: 'تحكم دقيق في كل تبويب تقرير، تصدير CSV، الطباعة، ورؤية كافة الفروع.',
                        descEn: 'Granular control over every report tab, CSV export, printing, and cross-branch visibility.',
                        risk: 'financial',
                        actions: [
                            self::act('reports.view', 'view', 'فتح مركز التقارير', 'Access Reports Hub', 'عرض صفحة التقارير والتحليلات في القائمة الجانبية.', 'Show and open the Reports & Analytics page.'),
                            self::act('reports.finance', 'view', 'تقرير المالية والأرباح', 'Finance Report Tab', 'عرض تبويب الإيرادات والمصروفات وصافي الربح والمستحقات.', 'View revenue, expenses, net profit, and pending receivables tab.', 'financial'),
                            self::act('reports.members', 'view', 'تقرير الأعضاء والاشتراكات', 'Members Report Tab', 'عرض تبويب نمو الأعضاء وحالات الاشتراكات والتجميد.', 'View member growth, subscription statuses, and freeze analytics tab.'),
                            self::act('reports.addons', 'view', 'تقرير الإضافات والحصص', 'Add-ons Report Tab', 'عرض تبويب مبيعات واستهلاك Classes و Coaching و Nutrition.', 'View Classes, Coaching, and Nutrition sales & consumption tab.'),
                            self::act('reports.attendance', 'view', 'تقرير الحضور وساعات الذروة', 'Attendance Report Tab', 'عرض تبويب تسجيلات الدخول والذروة ومعدل الرفض.', 'View check-in traffic, peak hours, and denied access tab.'),
                            self::act('reports.crm', 'view', 'تقرير المبيعات و CRM', 'CRM Report Tab', 'عرض تبويب العملاء المحتملين ومعدل التحويل وأداء المسارات.', 'View leads, conversion rates, and pipeline performance tab.'),
                            self::act('reports.print', 'operate', 'طباعة التقارير (Print)', 'Print Reports', 'إظهار واستخدام زر طباعة التقرير بتنسيق جاهز للورق و PDF.', 'Show and execute the print-friendly report button.'),
                            self::act('reports.export', 'operate', 'تصدير CSV', 'Export CSV', 'تحميل بيانات التقرير الحالي كملف Excel/CSV محمي.', 'Download current report data as a formula-safe CSV file.', 'financial', 'يسمح بسحب البيانات خارج النظام ويُسجل في سجل التدقيق.', 'Allows extracting data outside the system; audited.'),
                            self::act('reports.view_all_branches', 'full', 'تقارير كل الفروع', 'All Branches Reports', 'التبديل بين كل الفروع وعرض التقارير المجمعة.', 'Switch across all branches and view consolidated reports.', 'critical', 'يكشف بيانات كل الفروع في التقارير والتصدير.', 'Exposes all-branch data in reports and exports.'),
                        ],
                    ),
                ],
            ],
            [
                'key' => 'front_desk',
                'icon' => 'heroicon-o-bolt',
                'title_ar' => 'الاستقبال والدخول',
                'title_en' => 'Front Desk & Access',
                'desc_ar' => 'كابينة الاستقبال السريع، تسجيل الدخول والخروج، التجاوز الإداري، ودعوات الضيوف.',
                'desc_en' => 'Rapid check-in terminal, entry/exit logs, manager override, and guest invitations.',
                'sections' => [
                    self::section(
                        key: 'front_desk',
                        icon: 'heroicon-o-qr-code',
                        titleAr: 'كابينة الاستقبال (Check-In)',
                        titleEn: 'Front Desk Terminal',
                        descAr: 'صلاحيات استخدام شاشة الاستقبال السريعة وأزرارها التفاعلية.',
                        descEn: 'Permissions for the reception check-in screen and quick-action buttons.',
                        risk: 'standard',
                        actions: [
                            self::act('front_desk.view', 'view', 'فتح كابينة الاستقبال', 'Open Front Desk', 'عرض شاشة الاستقبال السريعة والبحث عن الأعضاء.', 'Open the Front Desk check-in terminal and member lookup.'),
                            self::act('front_desk.checkin', 'operate', 'تسجيل دخول عضو', 'Check In Member', 'تفعيل زر تسجيل الدخول السريع وفحص أهلية الاشتراك.', 'Use the rapid check-in button and eligibility engine.'),
                            self::act('front_desk.checkout', 'operate', 'تسجيل خروج عضو', 'Check Out Member', 'إنهاء الزيارة المفتوحة من قائمة المتواجدين حالياً.', 'Check out an active visit from the currently-inside list.'),
                            self::act('front_desk.quick_actions', 'operate', 'الأزرار السريعة بالاستقبال', 'Quick Action Tabs', 'إظهار تبويبات التجديد، الدفع، التجميد، والدعوات داخل الاستقبال.', 'Show renew, payment, freeze, and invitation quick tabs in Front Desk.'),
                            self::act('front_desk.manage_addons', 'operate', 'خصم وعرض الإضافات بالاستقبال', 'Manage Add-ons in Desk', 'عرض تبويب الإضافات واستخدام زر خصم الحصة من كابينة الاستقبال.', 'View add-ons tab and trigger session deduction from Front Desk.'),
                            self::act('front_desk.override', 'full', 'تجاوز منع الدخول (Override)', 'Override Entry Denial', 'السماح بدخول عضو مرفوض مع تسجيل السبب الإلزامي والتدقيق.', 'Allow entry for a denied member with mandatory reason & audit log.', 'critical', 'يتجاوز قواعد الاشتراك/الحظر/التجميد ويُسجل أمنياً.', 'Bypasses subscription/block/freeze checks; security audited.'),
                        ],
                    ),
                    self::section(
                        key: 'checkins',
                        icon: 'heroicon-o-arrow-right-end-on-rectangle',
                        titleAr: 'سجل الحضور والدخول',
                        titleEn: 'Check-In Logs',
                        descAr: 'استعراض وتصدير وإدارة سجلات الحضور والتجاوزات الإدارية.',
                        descEn: 'View, export, print, and manage attendance records and overrides.',
                        risk: 'standard',
                        actions: [
                            self::act('checkins.view', 'view', 'عرض سجل الحضور', 'View Check-Ins', 'فتح جدول سجلات الدخول والخروج.', 'Access the check-in and check-out logs table.'),
                            self::act('checkins.view_branch', 'view', 'نطاق: حضور فرعه فقط', 'Scope: Own Branch', 'مشاهدة سجلات دخول فرعه المحدد فقط.', 'View check-in records belonging to the user branch only.', 'info'),
                            self::act('checkins.view_all', 'full', 'نطاق: حضور كل الفروع', 'Scope: All Branches', 'مشاهدة سجلات الحضور عبر جميع الفروع.', 'View check-in records across every branch.', 'critical'),
                            self::act('checkins.create', 'operate', 'إنشاء سجل دخول', 'Create Check-In', 'إضافة حركة دخول جديدة يدوياً أو عبر الكابينة.', 'Create a new check-in record manually or from kiosk.'),
                            self::act('checkins.update', 'operate', 'تعديل/إنهاء سجل حضور', 'Update Check-In', 'تسجيل وقت الخروج أو تحديث ملاحظات الزيارة.', 'Update visit notes or record check-out timestamp.'),
                            self::act('checkins.override', 'full', 'صلاحية تجاوز الرفض', 'Override Denied Check-In', 'تنفيذ تجاوز إداري للدخول المرفوض.', 'Execute an administrative override for a denied check-in.', 'critical', 'حساسية أمنية عالية ويُسجل في سجل التدقيق.', 'High security impact; logged in audit trail.'),
                            self::act('checkins.delete', 'full', 'حذف سجل حضور', 'Delete Check-In', 'حذف (Soft Delete) سجل حضور.', 'Soft-delete a check-in record.', 'critical'),
                            self::act('checkins.print', 'operate', 'طباعة سجل الحضور', 'Print Check-Ins', 'طباعة بيانات الحضور.', 'Print check-in records.'),
                            self::act('checkins.export', 'operate', 'تصدير سجل الحضور CSV', 'Export Check-Ins', 'تصدير بيانات الحضور خارج النظام.', 'Export attendance records as CSV.', 'financial'),
                        ],
                    ),
                    self::section(
                        key: 'invitations',
                        icon: 'heroicon-o-ticket',
                        titleAr: 'دعوات الضيوف (Invitations)',
                        titleEn: 'Guest Invitations',
                        descAr: 'إصدار واستخدام وإلغاء دعوات الضيوف المرتبطة بباقات الأعضاء.',
                        descEn: 'Issue, redeem, update, and export guest passes attached to member plans.',
                        risk: 'standard',
                        actions: [
                            self::act('invitations.view', 'view', 'عرض الدعوات', 'View Invitations', 'فتح قائمة دعوات الضيوف وحالاتها.', 'Open the guest invitations list and statuses.'),
                            self::act('invitations.view_branch', 'view', 'نطاق: دعوات فرعه', 'Scope: Own Branch', 'رؤية دعوات الضيوف لفرعه فقط.', 'View guest invitations in the user branch only.', 'info'),
                            self::act('invitations.view_all', 'full', 'نطاق: كل الفروع', 'Scope: All Branches', 'رؤية دعوات الضيوف عبر جميع الفروع.', 'View guest invitations across all branches.', 'critical'),
                            self::act('invitations.create', 'operate', 'إصدار دعوة ضيف', 'Issue Invitation', 'خصم دعوة من رصيد اشتراك العضو وإصدار كود ضيف.', 'Consume a guest pass from a subscription and issue a code.'),
                            self::act('invitations.update', 'operate', 'تعديل دعوة ضيف', 'Update Invitation', 'تعديل بيانات الضيف أو حالة الدعوة.', 'Edit guest information or invitation status.'),
                            self::act('invitations.redeem', 'operate', 'تسجيل دخول ضيف (Redeem)', 'Redeem Invitation', 'تفعيل دخول الضيف باستخدام كود الدعوة GST-.', 'Redeem a guest pass using its GST- code.'),
                            self::act('invitations.delete', 'full', 'حذف/إلغاء دعوة', 'Delete Invitation', 'إلغاء أو حذف دعوة ضيف.', 'Delete or cancel a guest invitation.', 'critical'),
                            self::act('invitations.print', 'operate', 'طباعة تذكرة الدعوة', 'Print Invitation', 'طباعة بطاقة دخول الضيف.', 'Print the guest invitation pass.'),
                            self::act('invitations.export', 'operate', 'تصدير الدعوات CSV', 'Export Invitations', 'تصدير سجل الدعوات.', 'Export guest invitations as CSV.'),
                        ],
                    ),
                ],
            ],
            [
                'key' => 'membership',
                'icon' => 'heroicon-o-user-group',
                'title_ar' => 'الأعضاء والاشتراكات',
                'title_en' => 'Members & Subscriptions',
                'desc_ar' => 'ملفات الأعضاء 360، الاشتراكات، التجميد، الإضافات (Classes/PT/Nutrition)، والملاحظات الغنية.',
                'desc_en' => 'Member 360 profiles, subscriptions, freezes, add-ons, and rich formatted notes.',
                'sections' => [
                    self::section(
                        key: 'members',
                        icon: 'heroicon-o-users',
                        titleAr: 'الأعضاء (Members 360)',
                        titleEn: 'Members',
                        descAr: 'تحكم في نطاق رؤية الأعضاء (المسندين له / فرعه / كل الفروع)، الحظر، والبيانات الحساسة.',
                        descEn: 'Control member scope (assigned own / branch / all), blocking, and sensitive PII.',
                        risk: 'financial',
                        actions: [
                            self::act('members.view', 'view', 'عرض الأعضاء', 'View Members', 'الدخول إلى قائمة الأعضاء وبروفايل العضو.', 'Access the members list and Member 360 profile.'),
                            self::act('members.view_own', 'view', 'نطاق: أعضاؤه فقط (المدرب/المندوب)', 'Scope: Own Members Only', 'عرض الأعضاء المسندين له فقط (مثل المتدربين الخاصين بالمدرب).', 'View only members assigned directly to this user.', 'info'),
                            self::act('members.view_branch', 'view', 'نطاق: أعضاء فرعه فقط', 'Scope: Own Branch', 'عرض كافة أعضاء فرعه المحدد.', 'View all members belonging to the user branch.', 'info'),
                            self::act('members.view_all', 'full', 'نطاق: أعضاء كل الفروع', 'Scope: All Branches', 'عرض أعضاء جميع الفروع بدون قيود.', 'View members across all branches.', 'critical'),
                            self::act('members.view_sensitive', 'operate', 'إظهار البيانات الشخصية الحساسة', 'View Sensitive PII', 'إظهار الرقم القومي/الهوية وبيانات التواصل الكاملة بدون إخفاء.', 'Show full national ID and unmasked contact details.', 'financial', 'بيانات شخصية محمية بخصوصية الأعضاء.', 'Protected personally identifiable information.'),
                            self::act('members.create', 'operate', 'إضافة عضو جديد', 'Create Member', 'تسجيل عضو جديد بالنظام.', 'Register a new gym member.'),
                            self::act('members.update', 'operate', 'تعديل بيانات عضو', 'Update Member', 'تحديث بيانات العضو وصورته وملاحظاته.', 'Update member profile details and photo.'),
                            self::act('members.block', 'full', 'حظر عضو (Blacklist)', 'Block Member', 'منع عضو من دخول الصالة مع سبب إلزامي.', 'Block a member from entry with a mandatory reason.', 'critical', 'يوقف وصول العضو فورياً عبر كافة البوابات.', 'Immediately revokes member access across gates.'),
                            self::act('members.unblock', 'full', 'فك حظر عضو', 'Unblock Member', 'إعادة تفعيل دخول عضو محظور.', 'Lift a block and restore member access.', 'critical'),
                            self::act('members.delete', 'full', 'حذف عضو', 'Delete Member', 'حذف ناعم (Soft Delete) لملف عضو.', 'Soft-delete a member record.', 'critical'),
                            self::act('members.print', 'operate', 'طباعة ملف/بطاقة العضو', 'Print Member Profile/QR', 'طباعة بطاقة العضوية أو ملف العضو.', 'Print member card or profile summary.'),
                            self::act('members.export', 'operate', 'تصدير الأعضاء CSV', 'Export Members', 'تصدير قاعدة بيانات الأعضاء.', 'Export member directory to CSV.', 'financial', 'يسمح بتنزيل قائمة العملاء خارج النظام.', 'Allows exporting the member database.'),
                            self::act('members.reassign_owner', 'full', 'تحويل العضو لمسؤول مبيعات', 'Hand Over to Sales', 'تغيير مسؤول المبيعات للعضو مع تسجيل التحويل في السجل.', 'Change the member sales owner, recording the hand-over in history.', 'financial', 'يغيّر مالك العميل ويظهر في السجل الزمني والتدقيق.', 'Moves account ownership; shown in the timeline and audit trail.'),
                        ],
                    ),
                    self::section(
                        key: 'subscriptions',
                        icon: 'heroicon-o-credit-card',
                        titleAr: 'الاشتراكات (Subscriptions)',
                        titleEn: 'Subscriptions',
                        descAr: 'إنشاء وتجديد وتمديد وإلغاء الاشتراكات مع ضبط نطاق الملكية (مبيعاته / فرعه / الكل).',
                        descEn: 'Create, renew, extend, and cancel subscriptions with ownership and branch scopes.',
                        risk: 'financial',
                        actions: [
                            self::act('subscriptions.view', 'view', 'عرض الاشتراكات', 'View Subscriptions', 'الدخول إلى جدول الاشتراكات وتفاصيلها.', 'Open the subscriptions table and detail view.'),
                            self::act('subscriptions.view_own', 'view', 'نطاق: اشتراكاته المباعة فقط', 'Scope: Own Sales Only', 'عرض الاشتراكات التي أنشأها أو باعها الموظف فقط.', 'View only subscriptions created or owned by this user.', 'info'),
                            self::act('subscriptions.view_branch', 'view', 'نطاق: اشتراكات فرعه', 'Scope: Own Branch', 'عرض اشتراكات فرعه فقط.', 'View all subscriptions in the user branch.', 'info'),
                            self::act('subscriptions.view_all', 'full', 'نطاق: اشتراكات كل الفروع', 'Scope: All Branches', 'عرض اشتراكات جميع الفروع.', 'View subscriptions across all branches.', 'critical'),
                            self::act('subscriptions.create', 'operate', 'إنشاء اشتراك جديد', 'Create Subscription', 'تسجيل باقة جديدة لعضو.', 'Sell and create a new subscription.'),
                            self::act('subscriptions.renew', 'operate', 'تجديد اشتراك', 'Renew Subscription', 'استخدام زر التجديد السريع من الجدول أو البروفايل أو الاستقبال.', 'Use the quick renew action across tables/profiles/desk.'),
                            self::act('subscriptions.update', 'operate', 'تعديل اشتراك', 'Update Subscription', 'تحديث بيانات الاشتراك غير المالية.', 'Edit subscription metadata.'),
                            self::act('subscriptions.extend', 'full', 'تمديد يدوي للأيام', 'Extend Subscription Days', 'إضافة أيام تعويضية للاشتراك مع سبب إلزامي.', 'Manually extend subscription end date with reason.', 'financial', 'يُغيّر مدة الاشتراك مباشرة ويُسجل في التدقيق.', 'Directly modifies paid duration; audited.'),
                            self::act('subscriptions.cancel', 'full', 'إلغاء اشتراك', 'Cancel Subscription', 'إلغاء اشتراك نشط وتحديث حالة العضو.', 'Cancel an active subscription and sync member status.', 'critical', 'إجراء مالي وتشغيلي خطير.', 'High-impact financial & operational action.'),
                            self::act('subscriptions.delete', 'full', 'حذف اشتراك', 'Delete Subscription', 'حذف ناعم لسجل الاشتراك.', 'Soft-delete a subscription.', 'critical'),
                            self::act('subscriptions.print', 'operate', 'طباعة عقد/تفاصيل الاشتراك', 'Print Subscription', 'طباعة بيانات الاشتراك.', 'Print subscription contract/summary.'),
                            self::act('subscriptions.export', 'operate', 'تصدير الاشتراكات CSV', 'Export Subscriptions', 'تصدير سجل الاشتراكات.', 'Export subscriptions as CSV.', 'financial'),
                        ],
                    ),
                    self::section(
                        key: 'freezes',
                        icon: 'heroicon-o-pause-circle',
                        titleAr: 'مركز التجميد (Freezes)',
                        titleEn: 'Freeze Center',
                        descAr: 'إنشاء واعتماد ورفض وفك تجميد الاشتراكات مع تمديد تاريخ الانتهاء التلقائي.',
                        descEn: 'Request, approve, reject, and end subscription freezes with auto-extension.',
                        risk: 'financial',
                        actions: [
                            self::act('freezes.view', 'view', 'عرض طلبات التجميد', 'View Freezes', 'فتح مركز التجميد وسجل التجميدات.', 'Open Freeze Center and freeze history.'),
                            self::act('freezes.view_own', 'view', 'نطاق: تجميدات أعضائه/طلباته', 'Scope: Own Only', 'عرض طلبات التجميد المرتبطة به فقط.', 'View freeze records linked to this user.', 'info'),
                            self::act('freezes.view_branch', 'view', 'نطاق: تجميدات فرعه', 'Scope: Own Branch', 'عرض تجميدات فرعه فقط.', 'View freezes within the user branch.', 'info'),
                            self::act('freezes.view_all', 'full', 'نطاق: كل الفروع', 'Scope: All Branches', 'عرض تجميدات جميع الفروع.', 'View freezes across all branches.', 'critical'),
                            self::act('freezes.create', 'operate', 'إنشاء طلب تجميد', 'Create Freeze', 'تسجيل طلب تجميد مع احتساب الرصيد المتاح.', 'Submit a freeze request with quota validation.'),
                            self::act('freezes.update', 'operate', 'تعديل تجميد', 'Update Freeze', 'تعديل بيانات أو سبب التجميد.', 'Edit freeze details or reason.'),
                            self::act('freezes.approve', 'full', 'اعتماد طلب التجميد', 'Approve Freeze', 'زر اعتماد التجميد وتحديث حالة الاشتراك إلى مجمّد.', 'Approve a pending freeze request and activate it.', 'financial', 'يوقف احتساب أيام الاشتراك ويعطل دخول العضو.', 'Pauses subscription days and blocks gate entry.'),
                            self::act('freezes.reject', 'full', 'رفض طلب التجميد', 'Reject Freeze', 'رفض طلب تجميد معلق.', 'Reject a pending freeze request.', 'financial'),
                            self::act('freezes.unfreeze', 'full', 'فك التجميد المبكر', 'Unfreeze Early', 'إنهاء التجميد مبكراً وإرجاع الأيام المتبقية تلقائياً.', 'End an active freeze early and refund remaining days.', 'financial'),
                            self::act('freezes.delete', 'full', 'حذف سجل تجميد', 'Delete Freeze', 'حذف سجل تجميد.', 'Soft-delete a freeze record.', 'critical'),
                            self::act('freezes.print', 'operate', 'طباعة إشعار تجميد', 'Print Freeze', 'طباعة تفاصيل التجميد.', 'Print freeze notice.'),
                            self::act('freezes.export', 'operate', 'تصدير التجميدات CSV', 'Export Freezes', 'تصدير سجل التجميدات.', 'Export freeze records as CSV.'),
                        ],
                    ),
                    self::section(
                        key: 'member_addons',
                        icon: 'heroicon-o-puzzle-piece',
                        titleAr: 'إضافات الأعضاء (Classes / PT / Nutrition)',
                        titleEn: 'Member Add-ons',
                        descAr: 'بيع، خصم الحصص بتأكيد، إرجاع الحصص، تجديد، وإلغاء إضافات الأعضاء.',
                        descEn: 'Assign, deduct with popup confirmation, return sessions, renew, and cancel member add-ons.',
                        risk: 'financial',
                        actions: [
                            self::act('member_addons.view', 'view', 'عرض إضافات الأعضاء', 'View Member Add-ons', 'مشاهدة باقات الكلاسات والتدريب والتغذية النشطة للأعضاء.', 'View active Classes, PT, and Nutrition packages for members.'),
                            self::act('member_addons.view_own', 'view', 'نطاق: إضافاته/متدربيه فقط', 'Scope: Own Add-ons', 'عرض الإضافات المسندة له كمدرب أو التي أنشأها فقط.', 'View only add-ons assigned to this trainer or created by user.', 'info'),
                            self::act('member_addons.view_branch', 'view', 'نطاق: إضافات فرعه', 'Scope: Own Branch', 'عرض إضافات أعضاء فرعه فقط.', 'View member add-ons within the user branch.', 'info'),
                            self::act('member_addons.view_all', 'full', 'نطاق: كل الفروع', 'Scope: All Branches', 'عرض إضافات أعضاء جميع الفروع.', 'View member add-ons across all branches.', 'critical'),
                            self::act('member_addons.create', 'operate', 'إضافة باقة إضافية لعضو', 'Assign Add-on', 'بيع أو إسناد إضافة جديدة لملف عضو.', 'Assign/sell a new add-on package to a member.'),
                            self::act('member_addons.update', 'operate', 'تعديل إضافة عضو', 'Update Member Add-on', 'تعديل المدرب أو بيانات الإضافة.', 'Update assigned trainer or add-on details.'),
                            self::act('member_addons.deduct', 'operate', 'خصم حصة/جلسة (Deduct)', 'Deduct Session', 'استخدام زر الخصم مع نافذة التأكيد وتسجيل السجل.', 'Deduct session credit via confirmation popup and usage log.'),
                            self::act('member_addons.reverse', 'full', 'إرجاع حصة بدون PIN (Return)', 'Reverse/Return Session', 'إرجاع الحصص المخصومة في أي تاريخ بدون رقم سري للمدير.', 'Return any deducted session (including past days) without manager PIN.', 'financial', 'يُعيد رصيداً مالياً/خدمياً للعضو ويجب حصره بالمديرين.', 'Restores paid session credit; restrict to managers.'),
                            self::act('member_addons.renew', 'operate', 'تجديد إضافة', 'Renew Add-on', 'تجديد باقة إضافية منتهية أو مستهلكة.', 'Renew an expired or depleted member add-on.'),
                            self::act('member_addons.cancel', 'full', 'إلغاء إضافة عضو', 'Cancel Add-on', 'إلغاء باقة إضافة نشطة.', 'Cancel an active member add-on.', 'critical'),
                            self::act('member_addons.delete', 'full', 'حذف إضافة عضو', 'Delete Add-on', 'حذف سجل إضافة عضو.', 'Soft-delete a member add-on record.', 'critical'),
                            self::act('member_addons.print', 'operate', 'طباعة سجل الحصص', 'Print Add-on Log', 'طباعة تفاصيل الإضافة وسجل الخصم والإرجاع.', 'Print add-on details and usage history.'),
                            self::act('member_addons.export', 'operate', 'تصدير الإضافات CSV', 'Export Member Add-ons', 'تصدير سجل إضافات الأعضاء.', 'Export member add-ons as CSV.'),
                        ],
                    ),
                    self::section(
                        key: 'member_notes',
                        icon: 'heroicon-o-document-text',
                        titleAr: 'الملاحظات والإرشادات (Lexical)',
                        titleEn: 'Member Rich Notes',
                        descAr: 'إدارة الإرشادات الغذائية العامة والتنبيهات المثبتة والملاحظات التدريبية.',
                        descEn: 'Manage nutrition guidelines, pinned reception alerts, and coaching notes.',
                        risk: 'standard',
                        actions: [
                            self::act('member_notes.view', 'view', 'عرض الملاحظات', 'View Notes', 'قراءة ملاحظات وإرشادات الأعضاء.', 'Read member rich notes and guidelines.'),
                            self::act('member_notes.view_own', 'view', 'نطاق: ملاحظاته فقط', 'Scope: Own Notes', 'رؤية الملاحظات التي كتبها فقط.', 'View only notes authored by this user.', 'info'),
                            self::act('member_notes.view_branch', 'view', 'نطاق: ملاحظات فرعه', 'Scope: Own Branch', 'رؤية ملاحظات أعضاء فرعه.', 'View notes for members in the user branch.', 'info'),
                            self::act('member_notes.view_all', 'full', 'نطاق: كل الفروع', 'Scope: All Branches', 'رؤية ملاحظات كل الفروع.', 'View notes across all branches.', 'critical'),
                            self::act('member_notes.create', 'operate', 'إضافة ملاحظة جديدة', 'Create Note', 'إنشاء ملاحظة أو خطة إرشادية باستخدام محرر النصوص.', 'Create formatted notes using the Lexical rich editor.'),
                            self::act('member_notes.update', 'operate', 'تعديل ملاحظة', 'Update Note', 'تعديل نص أو تنسيق ملاحظة قائمة.', 'Edit existing note content or formatting.'),
                            self::act('member_notes.pin', 'operate', 'تثبيت تنبيه للاستقبال (Pin)', 'Pin Reception Alert', 'تثبيت الملاحظة للظهور كتنبيه بارز عند مسح العضو.', 'Pin notes to surface as prominent alerts during check-in.'),
                            self::act('member_notes.delete', 'full', 'حذف ملاحظة', 'Delete Note', 'حذف ملاحظة عضو.', 'Soft-delete a member note.', 'critical'),
                            self::act('member_notes.print', 'operate', 'طباعة الإرشادات الغذائية', 'Print Guidelines', 'طباعة الملاحظة/الإرشادات للعضو.', 'Print formatted note or nutrition guideline.'),
                            self::act('member_notes.export', 'operate', 'تصدير الملاحظات', 'Export Notes', 'تصدير بيانات الملاحظات.', 'Export notes records.'),
                            self::act('member_notes.manage_all', 'full', 'تعديل وحذف ملاحظات الآخرين', 'Manage Any Note', 'تعديل أو حذف ملاحظة كتبها موظف آخر (المدير فقط).', 'Edit or delete a note written by another staff member (manager only).', 'critical', 'تعديل كلام موظف آخر يجب أن يقتصر على المديرين.', 'Rewriting another staff member words must stay with managers.'),
                        ],
                    ),
                    self::section(
                        key: 'member_calls',
                        icon: 'heroicon-o-phone',
                        titleAr: 'سجل المكالمات (Call Log)',
                        titleEn: 'Call Log',
                        descAr: 'تسجيل مكالمات الأعضاء: التاريخ والاتجاه والمدة والنتيجة والملاحظات المنسقة، ومن يرى السجل.',
                        descEn: 'Log member calls with date, direction, duration, outcome and rich notes, and control who reads the log.',
                        risk: 'standard',
                        actions: [
                            self::act('member_calls.view', 'view', 'عرض سجل المكالمات', 'View Call Log', 'فتح سجل المكالمات وقراءة تفاصيلها.', 'Open the call log and read call details.'),
                            self::act('member_calls.view_own', 'view', 'نطاق: مكالماته فقط', 'Scope: Own Calls', 'رؤية المكالمات التي سجلها أو أجراها فقط.', 'View only calls this user logged or made.', 'info'),
                            self::act('member_calls.view_branch', 'view', 'نطاق: مكالمات فرعه', 'Scope: Own Branch', 'رؤية مكالمات أعضاء فرعه فقط.', 'View calls for members in the user branch.', 'info'),
                            self::act('member_calls.view_all', 'full', 'نطاق: كل الفروع', 'Scope: All Branches', 'رؤية مكالمات كل الفروع.', 'View calls across all branches.', 'critical'),
                            self::act('member_calls.create', 'operate', 'تسجيل مكالمة', 'Log a Call', 'تسجيل مكالمة واردة أو صادرة على ملف العضو.', 'Record an incoming or outgoing call on a member.'),
                            self::act('member_calls.update', 'operate', 'تعديل مكالمة', 'Update Call', 'تصحيح تفاصيل أو ملاحظات مكالمة مسجلة.', 'Correct the details or notes of a logged call.'),
                            self::act('member_calls.delete', 'full', 'حذف مكالمة', 'Delete Call', 'حذف ناعم لسجل مكالمة.', 'Soft-delete a call record.', 'critical'),
                            self::act('member_calls.export', 'operate', 'تصدير سجل المكالمات CSV', 'Export Call Log', 'تصدير سجل المكالمات للمراجعة.', 'Export the call log for review.'),
                        ],
                    ),
                    self::section(
                        key: 'member_followups',
                        icon: 'heroicon-o-clock',
                        titleAr: 'المتابعات (Follow-ups)',
                        titleEn: 'Follow-ups',
                        descAr: 'جدولة المتابعة القادمة لكل عضو: التاريخ والمسؤول والحالة، وشاشة المتابعات المستحقة.',
                        descEn: 'Schedule each member next follow-up with date, owner and state, plus the due follow-ups worklist.',
                        risk: 'standard',
                        actions: [
                            self::act('member_followups.view', 'view', 'عرض المتابعات', 'View Follow-ups', 'فتح شاشة المتابعات المستحقة وقراءتها.', 'Open and read the due follow-ups screen.'),
                            self::act('member_followups.view_own', 'view', 'نطاق: متابعاته فقط', 'Scope: Own Follow-ups', 'رؤية المتابعات المسندة له فقط.', 'View only follow-ups owned by this user.', 'info'),
                            self::act('member_followups.view_branch', 'view', 'نطاق: متابعات فرعه', 'Scope: Own Branch', 'رؤية متابعات أعضاء فرعه فقط.', 'View follow-ups for members in the user branch.', 'info'),
                            self::act('member_followups.view_all', 'full', 'نطاق: كل الفروع', 'Scope: All Branches', 'رؤية متابعات كل الفروع.', 'View follow-ups across all branches.', 'critical'),
                            self::act('member_followups.create', 'operate', 'إنشاء متابعة', 'Create Follow-up', 'جدولة متابعة جديدة لعضو أو من مكالمة.', 'Schedule a follow-up for a member or from a call.'),
                            self::act('member_followups.update', 'operate', 'تعديل متابعة', 'Update Follow-up', 'تعديل موضوع أو تاريخ أو ملاحظات متابعة.', 'Edit a follow-up subject, date or notes.'),
                            self::act('member_followups.close', 'operate', 'إنهاء / تأجيل / إلغاء متابعة', 'Close Follow-up', 'تعليم المتابعة كمنتهية أو تأجيلها أو إلغائها.', 'Mark a follow-up done, snooze it, or cancel it.'),
                            self::act('member_followups.assign', 'full', 'تغيير مسؤول المتابعة', 'Assign Follow-up', 'إسناد المتابعة لموظف آخر.', 'Hand a follow-up to another staff member.', 'financial', 'قد يخفي متابعة عن صاحبها الأصلي.', 'Can move an item away from its original owner.'),
                            self::act('member_followups.delete', 'full', 'حذف متابعة', 'Delete Follow-up', 'حذف ناعم لمتابعة.', 'Soft-delete a follow-up.', 'critical'),
                            self::act('member_followups.export', 'operate', 'تصدير المتابعات CSV', 'Export Follow-ups', 'تصدير قائمة المتابعات.', 'Export the follow-up list.'),
                        ],
                    ),
                ],
            ],
            [
                'key' => 'crm',
                'icon' => 'heroicon-o-funnel',
                'title_ar' => 'المبيعات وإدارة العملاء (CRM)',
                'title_en' => 'Sales & CRM',
                'desc_ar' => 'العملاء المحتملون (Leads)، لوحة الكانبان، المسارات، العروض واعتماد الخصومات.',
                'desc_en' => 'Leads, Kanban pipeline board, pipelines CRUD, offers, and discount approvals.',
                'sections' => [
                    self::section(
                        key: 'leads',
                        icon: 'heroicon-o-user-plus',
                        titleAr: 'العملاء المحتملون (Leads)',
                        titleEn: 'Leads',
                        descAr: 'عزل كامل لبيانات المندوب (عملاؤه فقط / فرعه / كل الفروع) والتحويل إلى عضو.',
                        descEn: 'Strict scope isolation (own leads / branch / all) and one-click lead conversion.',
                        risk: 'financial',
                        actions: [
                            self::act('leads.view', 'view', 'عرض العملاء المحتملين', 'View Leads', 'الدخول إلى جدول العملاء المحتملين وملف Lead 360.', 'Access the leads list and Lead 360 view.'),
                            self::act('leads.view_own', 'view', 'نطاق: عملاؤه فقط (Own Leads)', 'Scope: Own Leads Only', 'يرى فقط العملاء المسندين له أو الذين أنشأهم.', 'Only see leads owned or created by this user.', 'info'),
                            self::act('leads.view_branch', 'view', 'نطاق: عملاء فرعه', 'Scope: Own Branch', 'يرى كافة عملاء فرعه فقط.', 'View all leads belonging to the user branch.', 'info'),
                            self::act('leads.view_all', 'full', 'نطاق: كل الفروع', 'Scope: All Branches', 'يرى كافة عملاء جميع الفروع.', 'View leads across all branches.', 'critical'),
                            self::act('leads.create', 'operate', 'إضافة عميل محتمل', 'Create Lead', 'تسجيل عميل جديد أو إضافة سريعة من الاستقبال/الكانبان.', 'Create a new lead or quick lead.'),
                            self::act('leads.update', 'operate', 'تعديل بيانات عميل', 'Update Lead', 'تحديث بيانات العميل ومرحلته وملاحظاته.', 'Update lead contact info, stage, and notes.'),
                            self::act('leads.log_activity', 'operate', 'تسجيل مكالمة/متابعة', 'Log Activity', 'إضافة نشاط متابعة وملاحظات تواصل للعميل.', 'Log manual calls, messages, meetings, and notes.'),
                            self::act('leads.assign', 'full', 'تحويل/إسناد عميل لموظف آخر', 'Assign/Transfer Lead', 'إعادة إسناد العميل لمندوب مبيعات آخر.', 'Reassign lead ownership to another sales rep.', 'financial'),
                            self::act('leads.convert', 'operate', 'تحويل إلى عضو واشتراك', 'Convert Lead to Member', 'تحويل العميل المحتمل إلى ملف عضو واشتراك فعلي.', 'Convert a lead into a real member and subscription.'),
                            self::act('leads.delete', 'full', 'حذف عميل محتمل', 'Delete Lead', 'حذف ناعم لسجل عميل محتمل.', 'Soft-delete a lead.', 'critical'),
                            self::act('leads.print', 'operate', 'طباعة ملف العميل', 'Print Lead 360', 'طباعة تفاصيل العميل المحتمل.', 'Print Lead 360 sheet.'),
                            self::act('leads.export', 'operate', 'تصدير العملاء CSV', 'Export Leads', 'تصدير قائمة العملاء المحتملين.', 'Export leads to CSV.', 'financial', 'بيانات مبيعات حساسة (أرقام هواتف).', 'Sensitive sales data including phone numbers.'),
                        ],
                    ),
                    self::section(
                        key: 'pipeline_board',
                        icon: 'heroicon-o-view-columns',
                        titleAr: 'لوحة المسار (Kanban)',
                        titleEn: 'Pipeline Board',
                        descAr: 'تحريك العملاء بين مراحل البيع والرجوع للخلف والتجاوز الإداري.',
                        descEn: 'Drag/move leads across stages, backward moves, and forced overrides.',
                        risk: 'standard',
                        actions: [
                            self::act('pipeline_board.view', 'view', 'عرض لوحة المسار', 'View Pipeline Board', 'فتح شاشة الكانبان التفاعلية.', 'Open the interactive Kanban pipeline board.'),
                            self::act('pipeline_board.move', 'operate', 'تحريك عميل للأمام', 'Move Lead Stage', 'نقل العميل للمرحلة التالية حسب القواعد.', 'Move a lead forward across pipeline stages.'),
                            self::act('pipeline_board.move_backward', 'operate', 'إرجاع عميل لمرحلة سابقة', 'Move Stage Backward', 'السماح بإرجاع العميل لمرحلة أسبق.', 'Allow moving a lead back to an earlier stage.'),
                            self::act('pipeline_board.force_move', 'full', 'تجاوز شروط المرحلة (Force Move)', 'Force Move Lead', 'تجاوز بوابات وقواعد الانتقال مع سبب إلزامي.', 'Bypass stage gates with a mandatory reason.', 'critical'),
                        ],
                    ),
                    self::section(
                        key: 'pipelines',
                        icon: 'heroicon-o-adjustments-horizontal',
                        titleAr: 'إدارة مسارات المبيعات',
                        titleEn: 'Pipelines Management',
                        descAr: 'إنشاء وتعديل وحذف المسارات والمراحل وقواعد الانتقال.',
                        descEn: 'Create, edit, delete pipelines, stages, and transition rules.',
                        risk: 'critical',
                        actions: [
                            self::act('pipelines.view', 'view', 'عرض المسارات', 'View Pipelines', 'استعراض قائمة المسارات وإعداداتها.', 'View pipelines configuration.'),
                            self::act('pipelines.create', 'operate', 'إنشاء مسار جديد', 'Create Pipeline', 'إضافة مسار مبيعات جديد.', 'Create a new sales pipeline.'),
                            self::act('pipelines.update', 'operate', 'تعديل مسار', 'Update Pipeline', 'تعديل اسم وإعدادات المسار.', 'Edit pipeline details and settings.'),
                            self::act('pipelines.manage_stages', 'full', 'إدارة المراحل والقواعد', 'Manage Stages & Rules', 'إضافة وترتيب وتعديل مراحل المسار وشروط الانتقال.', 'Manage stages, order, and transition rules.', 'critical'),
                            self::act('pipelines.delete', 'full', 'حذف مسار', 'Delete Pipeline', 'حذف مسار مبيعات.', 'Delete a pipeline.', 'critical'),
                        ],
                    ),
                    self::section(
                        key: 'offers',
                        icon: 'heroicon-o-tag',
                        titleAr: 'العروض والأسعار والخصومات',
                        titleEn: 'Offers & Quotes',
                        descAr: 'إصدار عروض الأسعار للعملاء واعتماد أو رفض الخصومات الاستثنائية.',
                        descEn: 'Create quotes/offers for leads and approve or reject exceptional discounts.',
                        risk: 'financial',
                        actions: [
                            self::act('offers.view', 'view', 'عرض العروض', 'View Offers', 'فتح قائمة عروض الأسعار.', 'View offers and quotes list.'),
                            self::act('offers.view_own', 'view', 'نطاق: عروضه فقط', 'Scope: Own Offers', 'رؤية العروض التي أنشأها فقط.', 'View only offers created by this user.', 'info'),
                            self::act('offers.view_branch', 'view', 'نطاق: عروض فرعه', 'Scope: Own Branch', 'رؤية عروض فرعه فقط.', 'View offers within the user branch.', 'info'),
                            self::act('offers.view_all', 'full', 'نطاق: كل الفروع', 'Scope: All Branches', 'رؤية عروض جميع الفروع.', 'View offers across all branches.', 'critical'),
                            self::act('offers.create', 'operate', 'إنشاء عرض سعر', 'Create Offer', 'إنشاء عرض سعر جديد لعميل محتمل.', 'Create a price offer for a lead.'),
                            self::act('offers.update', 'operate', 'تعديل عرض', 'Update Offer', 'تحديث تفاصيل العرض قبل الاعتماد.', 'Edit an offer before approval.'),
                            self::act('offers.approve', 'full', 'اعتماد الخصومات والعروض', 'Approve Offer/Discount', 'زر اعتماد العروض ذات الخصومات فوق حد المندوب.', 'Approve offers with discounts exceeding rep limits.', 'financial', 'يؤثر مباشرة على إيرادات الصالة.', 'Directly impacts gym pricing and revenue.'),
                            self::act('offers.reject', 'full', 'رفض عرض سعر', 'Reject Offer', 'رفض عرض معلق.', 'Reject a pending offer.', 'financial'),
                            self::act('offers.delete', 'full', 'حذف عرض', 'Delete Offer', 'حذف عرض سعر.', 'Soft-delete an offer.', 'critical'),
                            self::act('offers.print', 'operate', 'طباعة عرض السعر', 'Print Offer', 'طباعة عرض السعر للعميل.', 'Print quote for client.'),
                            self::act('offers.export', 'operate', 'تصدير العروض CSV', 'Export Offers', 'تصدير سجل العروض.', 'Export offers as CSV.'),
                        ],
                    ),
                ],
            ],
            [
                'key' => 'catalog',
                'icon' => 'heroicon-o-sparkles',
                'title_ar' => 'الباقات والخدمات والحصص',
                'title_en' => 'Catalog & Classes',
                'desc_ar' => 'باقات العضوية، مكتبة المزايا، كتالوج الإضافات، وجدول الحصص والمدربين.',
                'desc_en' => 'Membership plans, feature library, add-on catalog, and gym classes schedule.',
                'sections' => [
                    self::section(
                        key: 'plans',
                        icon: 'heroicon-o-squares-plus',
                        titleAr: 'الباقات (Plans)',
                        titleEn: 'Plans',
                        descAr: 'إنشاء وتسعير باقات العضوية وحدود التجميد والدعوات.',
                        descEn: 'Configure membership plans, pricing, freeze limits, and guest quotas.',
                        risk: 'financial',
                        actions: [
                            self::act('plans.view', 'view', 'عرض الباقات', 'View Plans', 'مشاهدة باقات العضوية وأسعارها.', 'View membership plans and pricing.'),
                            self::act('plans.create', 'operate', 'إنشاء باقة جديدة', 'Create Plan', 'إضافة باقة عضوية جديدة للنظام.', 'Create a new membership plan.'),
                            self::act('plans.update', 'operate', 'تعديل باقة وتسعير', 'Update Plan', 'تغيير السعر أو المدة أو مزايا الباقة.', 'Modify plan price, duration, or limits.', 'financial'),
                            self::act('plans.delete', 'full', 'حذف باقة', 'Delete Plan', 'حذف/أرشفة باقة.', 'Delete or archive a plan.', 'critical'),
                            self::act('plans.print', 'operate', 'طباعة قائمة الباقات', 'Print Plans', 'طباعة جدول الباقات.', 'Print plans sheet.'),
                            self::act('plans.export', 'operate', 'تصدير الباقات CSV', 'Export Plans', 'تصدير بيانات الباقات.', 'Export plans to CSV.'),
                        ],
                    ),
                    self::section(
                        key: 'features',
                        icon: 'heroicon-o-check-badge',
                        titleAr: 'مكتبة المزايا (Features)',
                        titleEn: 'Feature Library',
                        descAr: 'إدارة المزايا القابلة للربط بالباقات.',
                        descEn: 'Manage attachable plan features.',
                        risk: 'standard',
                        actions: [
                            self::act('features.view', 'view', 'عرض المزايا', 'View Features', 'فتح مكتبة مزايا الباقات.', 'View the feature library.'),
                            self::act('features.create', 'operate', 'إضافة ميزة', 'Create Feature', 'إضافة ميزة جديدة للباقات.', 'Add a new feature.'),
                            self::act('features.update', 'operate', 'تعديل ميزة', 'Update Feature', 'تعديل تفاصيل ميزة قائمة.', 'Edit a feature.'),
                            self::act('features.delete', 'full', 'حذف ميزة', 'Delete Feature', 'حذف ميزة من المكتبة.', 'Delete a feature.', 'critical'),
                        ],
                    ),
                    self::section(
                        key: 'addons',
                        icon: 'heroicon-o-cube',
                        titleAr: 'كتالوج الإضافات والخدمات',
                        titleEn: 'Add-ons Catalog',
                        descAr: 'إعداد باقات Classes و Coaching و Nutrition وأسعارها.',
                        descEn: 'Configure Classes, Coaching, and Nutrition add-on templates and prices.',
                        risk: 'financial',
                        actions: [
                            self::act('addons.view', 'view', 'عرض كتالوج الإضافات', 'View Add-ons Catalog', 'مشاهدة قوالب الإضافات المتاحة للبيع.', 'View available add-on templates.'),
                            self::act('addons.create', 'operate', 'إنشاء إضافة جديدة', 'Create Add-on', 'إضافة خدمة/باقة جديدة للكتالوج.', 'Create a new add-on template.'),
                            self::act('addons.update', 'operate', 'تعديل إضافة وسعرها', 'Update Add-on', 'تعديل عدد الجلسات أو السعر أو الوصف.', 'Modify sessions count, price, or description.', 'financial'),
                            self::act('addons.delete', 'full', 'حذف إضافة', 'Delete Add-on', 'حذف قالب إضافة.', 'Delete an add-on template.', 'critical'),
                        ],
                    ),
                    self::section(
                        key: 'classes',
                        icon: 'heroicon-o-calendar-days',
                        titleAr: 'الحصص والمدربون',
                        titleEn: 'Gym Classes',
                        descAr: 'إدارة جدول الحصص الجماعية وسعتها وإسناد المدربين.',
                        descEn: 'Manage group class schedules, capacity, and assigned trainers.',
                        risk: 'standard',
                        actions: [
                            self::act('classes.view', 'view', 'عرض جدول الحصص', 'View Classes', 'استعراض الحصص الجماعية.', 'View group classes schedule.'),
                            self::act('classes.view_own', 'view', 'نطاق: حصصه فقط', 'Scope: Own Classes', 'مشاهدة الحصص المسندة له كمدرب فقط.', 'View only classes assigned to this trainer.', 'info'),
                            self::act('classes.view_branch', 'view', 'نطاق: حصص فرعه', 'Scope: Own Branch', 'مشاهدة حصص فرعه فقط.', 'View classes in the user branch.', 'info'),
                            self::act('classes.view_all', 'full', 'نطاق: كل الفروع', 'Scope: All Branches', 'مشاهدة حصص جميع الفروع.', 'View classes across all branches.', 'critical'),
                            self::act('classes.create', 'operate', 'إنشاء حصة جديدة', 'Create Class', 'إضافة موعد حصة جديدة.', 'Create a class session.'),
                            self::act('classes.update', 'operate', 'تعديل حصة', 'Update Class', 'تغيير توقيت أو مدرب أو سعة الحصة.', 'Update class time, trainer, or capacity.'),
                            self::act('classes.delete', 'full', 'حذف حصة', 'Delete Class', 'حذف حصة من الجدول.', 'Delete a class.', 'critical'),
                            self::act('classes.print', 'operate', 'طباعة جدول الحصص', 'Print Classes', 'طباعة الجدول الأسبوعي للحصص.', 'Print weekly class timetable.'),
                            self::act('classes.export', 'operate', 'تصدير الحصص CSV', 'Export Classes', 'تصدير جدول الحصص.', 'Export classes as CSV.'),
                        ],
                    ),
                ],
            ],
            [
                'key' => 'finance',
                'icon' => 'heroicon-o-banknotes',
                'title_ar' => 'المالية والخزينة',
                'title_en' => 'Finance & Treasury',
                'desc_ar' => 'المدفوعات، التحصيل والاسترداد، الفواتير الضريبية، صندوق النقدية، والمصروفات.',
                'desc_en' => 'Payments, mark-paid & refunds, tax invoices, cash registers, and expenses.',
                'sections' => [
                    self::section(
                        key: 'payments',
                        icon: 'heroicon-o-currency-dollar',
                        titleAr: 'المدفوعات والتحصيل (Payments)',
                        titleEn: 'Payments',
                        descAr: 'تحصيل، تأكيد دفع، واسترداد المدفوعات مع عزل الفروع والملكية.',
                        descEn: 'Record payments, mark paid, and issue refunds with branch/ownership isolation.',
                        risk: 'financial',
                        actions: [
                            self::act('payments.view', 'view', 'عرض المدفوعات', 'View Payments', 'فتح جدول الإيصالات والمدفوعات.', 'Open the receipts and payments table.'),
                            self::act('payments.view_own', 'view', 'نطاق: مدفوعات اشتراكاته فقط', 'Scope: Own Sales Payments', 'عرض المدفوعات المرتبطة بالاشتراكات التي باعها فقط.', 'View only payments linked to subscriptions sold by this user.', 'info'),
                            self::act('payments.view_branch', 'view', 'نطاق: مدفوعات فرعه', 'Scope: Own Branch', 'عرض مدفوعات فرعه فقط.', 'View payments in the user branch.', 'info'),
                            self::act('payments.view_all', 'full', 'نطاق: كل الفروع', 'Scope: All Branches', 'عرض مدفوعات جميع الفروع.', 'View payments across all branches.', 'critical'),
                            self::act('payments.create', 'operate', 'تسجيل دفعة جديدة', 'Record Payment', 'تسجيل تحصيل مالي جديد.', 'Record a new payment transaction.'),
                            self::act('payments.update', 'operate', 'تعديل دفعة', 'Update Payment', 'تعديل ملاحظات أو بيانات دفعة.', 'Edit payment details/notes.'),
                            self::act('payments.mark_paid', 'full', 'تأكيد التحصيل (Mark Paid)', 'Mark Payment Paid', 'تحويل دفعة معلقة إلى مدفوعة وتحديث رصيد الاشتراك.', 'Mark pending payment as paid and sync balances.', 'financial'),
                            self::act('payments.refund', 'full', 'استرداد مالي (Refund)', 'Refund Payment', 'استرجاع مبلغ مالي مدفوع وتعديل الرصيد.', 'Issue a financial refund and adjust balance.', 'critical', 'يخرج أموالاً من الخزينة ويُسجل في التدقيق.', 'Reverses collected funds; strictly audited.'),
                            self::act('payments.delete', 'full', 'حذف دفعة', 'Delete Payment', 'حذف ناعم لسجل دفعة.', 'Soft-delete a payment record.', 'critical'),
                            self::act('payments.print', 'operate', 'طباعة إيصال الدفع', 'Print Receipt', 'طباعة إيصال الدفع للعضو.', 'Print payment receipt.'),
                            self::act('payments.export', 'operate', 'تصدير المدفوعات CSV', 'Export Payments', 'تصدير سجل المدفوعات.', 'Export payments to CSV.', 'financial'),
                        ],
                    ),
                    self::section(
                        key: 'invoices',
                        icon: 'heroicon-o-document-currency-dollar',
                        titleAr: 'الفواتير الضريبية (Invoices)',
                        titleEn: 'Tax Invoices',
                        descAr: 'عرض وإصدار وتحديث وطباعة وتصدير الفواتير الضريبية.',
                        descEn: 'View, issue, update, print, and export tax invoices.',
                        risk: 'financial',
                        actions: [
                            self::act('invoices.view', 'view', 'عرض الفواتير', 'View Invoices', 'فتح قائمة الفواتير الضريبية.', 'Open the tax invoices list.'),
                            self::act('invoices.view_branch', 'view', 'نطاق: فواتير فرعه', 'Scope: Own Branch', 'رؤية فواتير فرعه فقط.', 'View invoices in the user branch.', 'info'),
                            self::act('invoices.view_all', 'full', 'نطاق: كل الفروع', 'Scope: All Branches', 'رؤية فواتير جميع الفروع.', 'View invoices across all branches.', 'critical'),
                            self::act('invoices.create', 'operate', 'إنشاء فاتورة', 'Create Invoice', 'إصدار فاتورة ضريبية جديدة.', 'Issue a new tax invoice.'),
                            self::act('invoices.update', 'operate', 'تعديل/تأكيد سداد فاتورة', 'Update Invoice', 'تحديث حالة الفاتورة أو بياناتها.', 'Update invoice status or details.', 'financial'),
                            self::act('invoices.delete', 'full', 'حذف فاتورة', 'Delete Invoice', 'حذف ناعم لفاتورة.', 'Soft-delete an invoice.', 'critical'),
                            self::act('invoices.print', 'operate', 'طباعة فاتورة ضريبية', 'Print Invoice', 'طباعة الفاتورة للعميل.', 'Print tax invoice.'),
                            self::act('invoices.export', 'operate', 'تصدير الفواتير CSV', 'Export Invoices', 'تصدير سجل الفواتير.', 'Export invoices to CSV.', 'financial'),
                        ],
                    ),
                    self::section(
                        key: 'cash_registers',
                        icon: 'heroicon-o-calculator',
                        titleAr: 'صندوق النقدية والورديات',
                        titleEn: 'Cash Registers',
                        descAr: 'فتح وإغلاق ورديات الكاشير وتسليم العهدة.',
                        descEn: 'Open, manage, and close cashier shifts and cash handovers.',
                        risk: 'financial',
                        actions: [
                            self::act('cash_registers.view', 'view', 'عرض الورديات', 'View Cash Registers', 'مشاهدة سجل ورديات الصندوق.', 'View cash register shift logs.'),
                            self::act('cash_registers.view_own', 'view', 'نطاق: وردياته فقط', 'Scope: Own Shifts', 'مشاهدة الورديات التي فتحها فقط.', 'View only shifts opened by this user.', 'info'),
                            self::act('cash_registers.view_branch', 'view', 'نطاق: ورديات فرعه', 'Scope: Own Branch', 'مشاهدة ورديات فرعه فقط.', 'View shifts in the user branch.', 'info'),
                            self::act('cash_registers.view_all', 'full', 'نطاق: كل الفروع', 'Scope: All Branches', 'مشاهدة ورديات جميع الفروع.', 'View shifts across all branches.', 'critical'),
                            self::act('cash_registers.create', 'operate', 'فتح وردية صندوق', 'Open Shift', 'فتح وردية جديدة برصيد افتتاحي.', 'Open a new cash register shift.'),
                            self::act('cash_registers.update', 'operate', 'تعديل بيانات وردية', 'Update Shift', 'تحديث ملاحظات أو عهدة الوردية.', 'Update shift metadata or cash notes.'),
                            self::act('cash_registers.close', 'full', 'إغلاق وردية الصندوق', 'Close Shift', 'تسوية العهدة الفعلية مقابل المتوقعة وإغلاق الوردية.', 'Count cash and close the active shift.', 'financial'),
                            self::act('cash_registers.delete', 'full', 'حذف وردية', 'Delete Shift', 'حذف سجل وردية.', 'Delete a cash register record.', 'critical'),
                            self::act('cash_registers.print', 'operate', 'طباعة تقرير تسليم الوردية', 'Print Shift Report', 'طباعة ملخص الإغلاق والعجز/الزيادة.', 'Print shift handover report.'),
                            self::act('cash_registers.export', 'operate', 'تصدير الورديات CSV', 'Export Shifts', 'تصدير سجل الورديات.', 'Export cash register logs to CSV.', 'financial'),
                        ],
                    ),
                    self::section(
                        key: 'expenses',
                        icon: 'heroicon-o-receipt-percent',
                        titleAr: 'المصروفات (Expenses)',
                        titleEn: 'Expenses',
                        descAr: 'تسجيل ومراجعة وحذف المصروفات التشغيلية.',
                        descEn: 'Record, review, update, and delete operational expenses.',
                        risk: 'financial',
                        actions: [
                            self::act('expenses.view', 'view', 'عرض المصروفات', 'View Expenses', 'فتح سجل المصروفات التشغيلية.', 'Open operational expenses log.'),
                            self::act('expenses.view_own', 'view', 'نطاق: مصروفاته المسجلة فقط', 'Scope: Own Expenses', 'رؤية المصروفات التي سجلها فقط.', 'View only expenses recorded by this user.', 'info'),
                            self::act('expenses.view_branch', 'view', 'نطاق: مصروفات فرعه', 'Scope: Own Branch', 'رؤية مصروفات فرعه فقط.', 'View expenses in the user branch.', 'info'),
                            self::act('expenses.view_all', 'full', 'نطاق: كل الفروع', 'Scope: All Branches', 'رؤية مصروفات جميع الفروع.', 'View expenses across all branches.', 'critical'),
                            self::act('expenses.create', 'operate', 'تسجيل مصروف', 'Create Expense', 'إضافة سند صرف تشغيلي جديد.', 'Record a new operational expense.'),
                            self::act('expenses.update', 'operate', 'تعديل مصروف', 'Update Expense', 'تعديل مبلغ أو بند مصروف مسجل.', 'Edit an existing expense.', 'financial'),
                            self::act('expenses.delete', 'full', 'حذف مصروف', 'Delete Expense', 'حذف سند مصروف.', 'Soft-delete an expense record.', 'critical'),
                            self::act('expenses.print', 'operate', 'طباعة سند الصرف', 'Print Expense', 'طباعة تفاصيل المصروف.', 'Print expense voucher.'),
                            self::act('expenses.export', 'operate', 'تصدير المصروفات CSV', 'Export Expenses', 'تصدير سجل المصروفات.', 'Export expenses to CSV.', 'financial'),
                        ],
                    ),
                ],
            ],
            [
                'key' => 'governance',
                'icon' => 'heroicon-o-shield-check',
                'title_ar' => 'الفروع والأمان والحوكمة',
                'title_en' => 'Branches, Security & System',
                'desc_ar' => 'إدارة الفروع والتبديل بينها، الموظفون، الأدوار والصلاحيات، الإعدادات، القوالب، وسجل التدقيق.',
                'desc_en' => 'Branch access & switching, staff, RBAC roles, settings, templates, and audit log.',
                'sections' => [
                    self::section(
                        key: 'branches',
                        icon: 'heroicon-o-building-office-2',
                        titleAr: 'الفروع ونطاق الرؤية',
                        titleEn: 'Branches & Scope',
                        descAr: 'صلاحيات رؤية فرع واحد أو كل الفروع والتبديل بينها وإدارتها.',
                        descEn: 'Permissions for single vs multi-branch access, switching, and branch CRUD.',
                        risk: 'critical',
                        actions: [
                            self::act('branches.view', 'view', 'عرض الفروع', 'View Branches', 'فتح قائمة الفروع.', 'Open the branches list.'),
                            self::act('branches.view_all', 'full', 'رؤية كل الفروع (Global Branch Access)', 'Access All Branches', 'مفتاح رئيسي يتيح للمستخدم رؤية بيانات جميع الفروع بدلاً من حصره في فرعه فقط.', 'Master key allowing access to every branch instead of only the assigned branch.', 'critical', 'يكسر عزل الفروع ويجب منحه للإدارة العليا فقط.', 'Bypasses branch isolation; grant to executives only.'),
                            self::act('branches.switch', 'operate', 'التبديل بين الفروع', 'Switch Active Branch', 'استخدام محدد الفروع في لوحة القيادة والتقارير.', 'Use the branch switcher selector in dashboards/reports.'),
                            self::act('branches.create', 'full', 'إضافة فرع جديد', 'Create Branch', 'إنشاء فرع جديد في النظام.', 'Add a new branch.', 'critical'),
                            self::act('branches.update', 'full', 'تعديل فرع', 'Update Branch', 'تحديث بيانات وسعة وإعدادات الفرع.', 'Update branch details and capacity.', 'critical'),
                            self::act('branches.delete', 'full', 'حذف فرع', 'Delete Branch', 'حذف ناعم لفرع.', 'Soft-delete a branch.', 'critical'),
                        ],
                    ),
                    self::section(
                        key: 'users',
                        icon: 'heroicon-o-identification',
                        titleAr: 'الموظفون والحسابات',
                        titleEn: 'Staff & Users',
                        descAr: 'إدارة حسابات الموظفين وتعيين الأدوار الوظيفية.',
                        descEn: 'Manage staff accounts and role assignments.',
                        risk: 'critical',
                        actions: [
                            self::act('users.view', 'view', 'عرض الموظفين', 'View Staff', 'فتح قائمة الموظفين (مع إخفاء حساب الدعم الفني تلقائياً).', 'Open staff list (support account always concealed).'),
                            self::act('users.view_branch', 'view', 'نطاق: موظفو فرعه فقط', 'Scope: Own Branch', 'مشاهدة موظفي فرعه فقط.', 'View staff in the user branch only.', 'info'),
                            self::act('users.view_all', 'full', 'نطاق: موظفو كل الفروع', 'Scope: All Branches', 'مشاهدة موظفي جميع الفروع.', 'View staff across all branches.', 'critical'),
                            self::act('users.create', 'operate', 'إضافة موظف جديد', 'Create Staff', 'إنشاء حساب موظف جديد.', 'Create a new staff account.', 'financial'),
                            self::act('users.update', 'full', 'تعديل حساب موظف', 'Update Staff', 'تعديل بيانات وحالة وفرع الموظف.', 'Edit staff profile, status, and branch.', 'critical'),
                            self::act('users.assign_roles', 'full', 'تعيين/تغيير أدوار الموظف', 'Assign Roles', 'تغيير الدور الوظيفي للموظف (مقيد بمنع تصعيد الصلاحيات).', 'Change staff roles (anti-escalation enforced).', 'critical', 'يغير مستوى الوصول الأمني للحساب.', 'Changes security access level of an account.'),
                            self::act('users.delete', 'full', 'حذف/تعطيل موظف', 'Delete Staff', 'حذف ناعم لحساب موظف (يُمنع حذف نفسه أو الدعم).', 'Soft-delete staff (self/support deletion blocked).', 'critical'),
                            self::act('users.export', 'operate', 'تصدير قائمة الموظفين CSV', 'Export Staff', 'تصدير بيانات الموظفين.', 'Export staff directory as CSV.', 'financial'),
                        ],
                    ),
                    self::section(
                        key: 'roles',
                        icon: 'heroicon-o-key',
                        titleAr: 'الأدوار والصلاحيات (RBAC)',
                        titleEn: 'Roles & Permissions',
                        descAr: 'إدارة الأدوار الوظيفية ومقارنة مصفوفة الصلاحيات (مع حماية Super Admin).',
                        descEn: 'Manage job roles and compare matrices (Super Admin immutable).',
                        risk: 'critical',
                        actions: [
                            self::act('roles.view', 'view', 'عرض الأدوار', 'View Roles', 'فتح قائمة الأدوار وصفحة تفاصيل الدور.', 'Open roles list and read-only role view.'),
                            self::act('roles.compare', 'view', 'مصفوفة مقارنة الأدوار', 'Compare Roles Matrix', 'فتح صفحة مقارنة الأدوار جنباً إلى جنب.', 'Open the side-by-side role comparison matrix.'),
                            self::act('roles.create', 'full', 'إنشاء دور جديد', 'Create Role', 'بناء دور مخصص جديد مع منع منح صلاحيات أعلى.', 'Create custom roles without privilege escalation.', 'critical'),
                            self::act('roles.update', 'full', 'تعديل صلاحيات دور', 'Update Role', 'تحديث صلاحيات الأدوار غير المحمية.', 'Modify non-immutable role permissions.', 'critical', 'يؤثر فوراً على كل الموظفين المرتبطين بالدور.', 'Immediately affects every user holding this role.'),
                            self::act('roles.delete', 'full', 'حذف دور', 'Delete Role', 'حذف الأدوار الفارغة وغير المحمية فقط.', 'Delete unassigned, non-protected roles only.', 'critical'),
                        ],
                    ),
                    self::section(
                        key: 'settings',
                        icon: 'heroicon-o-cog-6-tooth',
                        titleAr: 'إعدادات المنظومة',
                        titleEn: 'System Settings',
                        descAr: 'التحكم في العملة، الضريبة، قواعد التجميد، ساعات السيدات، وقواعد الدخول.',
                        descEn: 'Configure currency, tax, freeze defaults, ladies hours, and check-in rules.',
                        risk: 'critical',
                        actions: [
                            self::act('settings.view', 'view', 'عرض الإعدادات', 'View Settings', 'فتح صفحة إعدادات المنظومة للاطلاع.', 'Open dynamic system settings page.'),
                            self::act('settings.update', 'full', 'تعديل وحفظ الإعدادات', 'Update Settings', 'تعديل العملة والضريبة والسياسات ومزامنتها مع النظام.', 'Update and sync currency, tax, and operational policies.', 'critical', 'يؤثر على النظام بالكامل.', 'Affects calculations across the entire system.'),
                        ],
                    ),
                    self::section(
                        key: 'notification_templates',
                        icon: 'heroicon-o-bell-alert',
                        titleAr: 'قوالب الإشعارات',
                        titleEn: 'Notification Templates',
                        descAr: 'إدارة نصوص القوالب الداخلية (ثنائية اللغة AR/EN).',
                        descEn: 'Manage internal bilingual AR/EN notification templates.',
                        risk: 'standard',
                        actions: [
                            self::act('notification_templates.view', 'view', 'عرض القوالب', 'View Templates', 'مشاهدة قوالب الإشعارات.', 'View notification templates.'),
                            self::act('notification_templates.create', 'operate', 'إضافة قالب', 'Create Template', 'إنشاء قالب إشعار جديد.', 'Create a notification template.'),
                            self::act('notification_templates.update', 'operate', 'تعديل قالب', 'Update Template', 'تحديث نصوص القالب.', 'Edit template copy.'),
                            self::act('notification_templates.delete', 'full', 'حذف قالب', 'Delete Template', 'حذف قالب إشعار.', 'Delete a template.', 'critical'),
                        ],
                    ),
                    self::section(
                        key: 'audit_logs',
                        icon: 'heroicon-o-clipboard-document-list',
                        titleAr: 'سجل التدقيق الأمني (Audit Log)',
                        titleEn: 'Audit Logs',
                        descAr: 'سجل غير قابل للتعديل أو الحذف يوثّق كل العمليات الحساسة.',
                        descEn: 'Immutable security audit log documenting every critical mutation.',
                        risk: 'critical',
                        actions: [
                            self::act('audit_logs.view', 'view', 'عرض سجل التدقيق', 'View Audit Logs', 'الاطلاع على سجل العمليات (قراءة فقط).', 'View audit trail records (read-only).'),
                            self::act('audit_logs.view_branch', 'view', 'نطاق: تدقيق فرعه فقط', 'Scope: Own Branch', 'رؤية سجلات تدقيق فرعه فقط.', 'View audit logs within the user branch.', 'info'),
                            self::act('audit_logs.view_all', 'full', 'نطاق: كل الفروع', 'Scope: All Branches', 'رؤية سجل التدقيق لجميع الفروع.', 'View audit logs across all branches.', 'critical'),
                            self::act('audit_logs.print', 'operate', 'طباعة سجل التدقيق', 'Print Audit Log', 'طباعة نسخة للمراجعة الأمنية.', 'Print audit logs for compliance review.'),
                            self::act('audit_logs.export', 'operate', 'تصدير سجل التدقيق CSV', 'Export Audit Log', 'تصدير السجل للمراجعة الخارجية.', 'Export audit logs as CSV.', 'critical'),
                        ],
                    ),
                ],
            ],
        ];
    }

    /** @return list<string> */
    public static function allPermissionNames(): array
    {
        $names = [];
        foreach (self::departments() as $dept) {
            foreach ($dept['sections'] as $section) {
                foreach ($section['actions'] as $action) {
                    $names[] = $action['key'];
                }
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Find plain-language metadata for any permission key.
     *
     * @return array<string, mixed>|null
     */
    public static function getPermissionMeta(string $permission): ?array
    {
        foreach (self::departments() as $dept) {
            foreach ($dept['sections'] as $section) {
                foreach ($section['actions'] as $action) {
                    if ($action['key'] === $permission) {
                        return [
                            ...$action,
                            'department_key' => $dept['key'],
                            'department_title_ar' => $dept['title_ar'],
                            'department_title_en' => $dept['title_en'],
                            'section_key' => $section['key'],
                            'section_title_ar' => $section['title_ar'],
                            'section_title_en' => $section['title_en'],
                        ];
                    }
                }
            }
        }

        return null;
    }

    /**
     * Rich metadata for every built-in and custom role (used in table badges, tooltips, templates).
     *
     * @return array<string, array<string, string>>
     */
    public static function allRolesMeta(): array
    {
        return [
            'super admin' => [
                'title_ar' => 'مدير النظام الأعلى (Super Admin)',
                'title_en' => 'Super Administrator',
                'scope_ar' => 'كافة الفروع والنظام بالكامل (محمي)',
                'scope_en' => 'Full System & All Branches (Protected)',
                'risk_level' => 'critical',
                'description_ar' => 'صلاحية مطلقة ومحمية لإدارة كامل النظام، الفروع، الإعدادات، الأدوار، والرقابة الأمنية. غير قابل للتعديل أو الحذف.',
                'description_en' => 'Immutable root authority across all branches, settings, roles, and audit trails.',
                'recommended_for_ar' => 'المالك التقني أو حساب الطوارئ فقط.',
                'recommended_for_en' => 'System owner or technical administrator only.',
            ],
            'owner' => [
                'title_ar' => 'المالك / الإدارة العليا (Owner)',
                'title_en' => 'Owner / Executive',
                'scope_ar' => 'كافة الفروع (صلاحيات تنفيذية كاملة)',
                'scope_en' => 'All Branches (Full Executive)',
                'risk_level' => 'critical',
                'description_ar' => 'كامل صلاحيات التشغيل والمالية والمبيعات والتقارير وتخصيص الأدوار عبر جميع الفروع (مع منع حذف نفسه أو تعديل سجل التدقيق).',
                'description_en' => 'Full operational, financial, CRM, reporting, and RBAC control across every branch.',
                'recommended_for_ar' => 'مالك الجيم والشركاء.',
                'recommended_for_en' => 'Gym owner and executive partners.',
            ],
            'branch manager' => [
                'title_ar' => 'مدير فرع (Branch Manager)',
                'title_en' => 'Branch Manager',
                'scope_ar' => 'فرعه فقط (كامل التشغيل)',
                'scope_en' => 'Assigned Branch (Full Ops)',
                'risk_level' => 'financial',
                'description_ar' => 'إدارة كاملة لتشغيل فرعه: الأعضاء، الاشتراكات، اعتماد التجميد والخصومات، تجاوز الدخول، إرجاع الحصص، الورديات، وتقارير فرعه.',
                'description_en' => 'Complete operations for their branch: members, freezes, approvals, overrides, session returns, shifts, and branch reports.',
                'recommended_for_ar' => 'مدراء الفروع والمشرفون.',
                'recommended_for_en' => 'Branch managers and supervisors.',
            ],
            'sales manager' => [
                'title_ar' => 'مدير المبيعات (Sales Manager)',
                'title_en' => 'Sales Manager',
                'scope_ar' => 'كل عملاء وعروض فرعه + الاعتمادات',
                'scope_en' => 'Branch CRM & Approvals',
                'risk_level' => 'financial',
                'description_ar' => 'إشراف كامل على الـ CRM، المسارات، توزيع العملاء المحتملين، اعتماد عروض الأسعار والخصومات، وتقارير المبيعات.',
                'description_en' => 'Full CRM oversight: pipelines, lead assignments, offer/discount approvals, and sales reports.',
                'recommended_for_ar' => 'قائد فريق المبيعات أو مدير الـ CRM.',
                'recommended_for_en' => 'Sales team lead or CRM manager.',
            ],
            'receptionist' => [
                'title_ar' => 'موظف استقبال (Receptionist)',
                'title_en' => 'Receptionist',
                'scope_ar' => 'فرعه فقط (تشغيل يومي)',
                'scope_en' => 'Assigned Branch (Daily Ops)',
                'risk_level' => 'standard',
                'description_ar' => 'كابينة الاستقبال السريع، تسجيل دخول/خروج الأعضاء، الدعوات، إنشاء الاشتراكات وتحصيل المدفوعات وفتح الوردية وخصم حصص الإضافات (بدون تقارير مالية أو تصدير).',
                'description_en' => 'Front desk terminal, check-in/out, guest passes, renewals, payment collection, shift opening, and add-on deduction.',
                'recommended_for_ar' => 'فريق الاستقبال والكاشير.',
                'recommended_for_en' => 'Front desk and reception team.',
            ],
            'accountant' => [
                'title_ar' => 'محاسب مالي (Accountant)',
                'title_en' => 'Accountant',
                'scope_ar' => 'فرعه فقط (المالية والتقارير)',
                'scope_en' => 'Assigned Branch (Finance)',
                'risk_level' => 'financial',
                'description_ar' => 'إدارة المدفوعات والفواتير والمصروفات والورديات والتقارير المالية والطباعة وتصدير CSV (بدون صلاحيات حذف أو دخول البوابات).',
                'description_en' => 'Payments, tax invoices, expenses, cash registers, financial reports, printing, and CSV exports.',
                'recommended_for_ar' => 'المحاسبون والمراقبون الماليون.',
                'recommended_for_en' => 'Accountants and financial controllers.',
            ],
            'trainer' => [
                'title_ar' => 'مدرب (Trainer)',
                'title_en' => 'Trainer',
                'scope_ar' => 'متدربوه وحصصه فقط (Own Scope)',
                'scope_en' => 'Own Members & Classes Only',
                'risk_level' => 'info',
                'description_ar' => 'رؤية أعضائه وحصصه وإضافاته المسندة له فقط، خصم جلسات التدريب، وكتابة ملاحظات وإرشادات غذائية وتدريبية (بدون أي بيانات مالية).',
                'description_en' => 'View only assigned members, classes, and add-ons; deduct sessions and write coaching/nutrition notes.',
                'recommended_for_ar' => 'المدربون الشخصيون ومدربو الحصص.',
                'recommended_for_en' => 'Personal trainers and class coaches.',
            ],
            'sales' => [
                'title_ar' => 'مندوب مبيعات (Sales)',
                'title_en' => 'Sales Rep',
                'scope_ar' => 'عملاؤه وعروضه فقط (Own Scope)',
                'scope_en' => 'Own Leads & Offers Only',
                'risk_level' => 'standard',
                'description_ar' => 'متابعة عملائه المحتملين فقط على لوحة الكانبان، تسجيل المكالمات، إنشاء العروض، وتحويل العملاء إلى اشتراكات جديدة (بدون اعتماد خصومات أو رؤية مبيعات الآخرين).',
                'description_en' => 'Manage own leads on Kanban, log activities, create offers, and convert leads into memberships.',
                'recommended_for_ar' => 'مندوبو المبيعات واستقطاب الأعضاء.',
                'recommended_for_en' => 'Sales representatives and advisors.',
            ],
        ];
    }

    /** @return array<string, string> */
    public static function getRoleMeta(string $roleName): array
    {
        $key = strtolower(trim($roleName));

        return self::allRolesMeta()[$key] ?? [
            'title_ar' => $roleName,
            'title_en' => $roleName,
            'scope_ar' => 'دور مخصص',
            'scope_en' => 'Custom Role',
            'risk_level' => 'standard',
            'description_ar' => 'دور وظيفي مخصص تم إنشاؤه من لوحة الأدوار والصلاحيات.',
            'description_en' => 'Custom operational role configured in the Roles & Permissions builder.',
            'recommended_for_ar' => 'حسب سياسة الإدارة.',
            'recommended_for_en' => 'As defined by management policy.',
        ];
    }

    /**
     * Exact least-privilege permission matrices for all 8 standard roles.
     *
     * @return array<string, list<string>>
     */
    public static function roleMatrices(): array
    {
        $all = self::allPermissionNames();

        return [
            'Super Admin' => $all,
            'Owner' => $all,
            'Branch Manager' => [
                'dashboard.view', 'dashboard.view_financials',
                'reports.view', 'reports.finance', 'reports.members', 'reports.addons', 'reports.attendance', 'reports.crm', 'reports.print', 'reports.export',
                'front_desk.view', 'front_desk.checkin', 'front_desk.checkout', 'front_desk.quick_actions', 'front_desk.manage_addons', 'front_desk.override',
                'checkins.view', 'checkins.view_branch', 'checkins.create', 'checkins.update', 'checkins.override', 'checkins.print', 'checkins.export',
                'invitations.view', 'invitations.view_branch', 'invitations.create', 'invitations.update', 'invitations.redeem', 'invitations.print', 'invitations.export',
                'members.view', 'members.view_branch', 'members.view_sensitive', 'members.create', 'members.update', 'members.block', 'members.unblock', 'members.print', 'members.export',
                'subscriptions.view', 'subscriptions.view_branch', 'subscriptions.create', 'subscriptions.renew', 'subscriptions.update', 'subscriptions.extend', 'subscriptions.cancel', 'subscriptions.print', 'subscriptions.export',
                'freezes.view', 'freezes.view_branch', 'freezes.create', 'freezes.update', 'freezes.approve', 'freezes.reject', 'freezes.unfreeze', 'freezes.print', 'freezes.export',
                'member_addons.view', 'member_addons.view_branch', 'member_addons.create', 'member_addons.update', 'member_addons.deduct', 'member_addons.reverse', 'member_addons.renew', 'member_addons.cancel', 'member_addons.print', 'member_addons.export',
                'member_notes.view', 'member_notes.view_branch', 'member_notes.create', 'member_notes.update', 'member_notes.pin', 'member_notes.delete', 'member_notes.print', 'member_notes.export',
                'member_calls.view', 'member_calls.view_branch', 'member_calls.create', 'member_calls.update', 'member_calls.delete', 'member_calls.export',
                'member_followups.view', 'member_followups.view_branch', 'member_followups.create', 'member_followups.update', 'member_followups.close', 'member_followups.assign', 'member_followups.delete', 'member_followups.export',
                'members.reassign_owner', 'member_notes.manage_all',
                'leads.view', 'leads.view_branch', 'leads.create', 'leads.update', 'leads.log_activity', 'leads.assign', 'leads.convert', 'leads.print', 'leads.export',
                'pipeline_board.view', 'pipeline_board.move', 'pipeline_board.move_backward', 'pipeline_board.force_move',
                'pipelines.view',
                'offers.view', 'offers.view_branch', 'offers.create', 'offers.update', 'offers.approve', 'offers.reject', 'offers.print', 'offers.export',
                'plans.view', 'plans.print', 'features.view', 'addons.view',
                'classes.view', 'classes.view_branch', 'classes.create', 'classes.update', 'classes.print', 'classes.export',
                'payments.view', 'payments.view_branch', 'payments.create', 'payments.mark_paid', 'payments.print', 'payments.export',
                'invoices.view', 'invoices.view_branch', 'invoices.create', 'invoices.print', 'invoices.export',
                'cash_registers.view', 'cash_registers.view_branch', 'cash_registers.create', 'cash_registers.update', 'cash_registers.close', 'cash_registers.print', 'cash_registers.export',
                'expenses.view', 'expenses.view_branch', 'expenses.create', 'expenses.update', 'expenses.print', 'expenses.export',
                'branches.view',
                'users.view', 'users.view_branch', 'users.create',
                'settings.view', 'settings.update',
                'notification_templates.view',
                'audit_logs.view', 'audit_logs.view_branch', 'audit_logs.print',
            ],
            'Sales Manager' => [
                'dashboard.view',
                'reports.view', 'reports.crm', 'reports.members', 'reports.print', 'reports.export',
                'members.view', 'members.view_branch', 'members.create', 'members.update', 'members.print',
                'subscriptions.view', 'subscriptions.view_branch', 'subscriptions.create', 'subscriptions.renew', 'subscriptions.print',
                'member_addons.view', 'member_addons.view_branch', 'member_addons.create',
                'member_notes.view', 'member_notes.view_branch', 'member_notes.create',
                'member_calls.view', 'member_calls.view_branch', 'member_calls.create', 'member_calls.update', 'member_calls.export',
                'member_followups.view', 'member_followups.view_branch', 'member_followups.create', 'member_followups.update', 'member_followups.close', 'member_followups.assign', 'member_followups.export',
                'members.reassign_owner', 'member_notes.manage_all',
                'leads.view', 'leads.view_branch', 'leads.create', 'leads.update', 'leads.log_activity', 'leads.assign', 'leads.convert', 'leads.print', 'leads.export',
                'pipeline_board.view', 'pipeline_board.move', 'pipeline_board.move_backward', 'pipeline_board.force_move',
                'pipelines.view', 'pipelines.create', 'pipelines.update', 'pipelines.manage_stages',
                'offers.view', 'offers.view_branch', 'offers.create', 'offers.update', 'offers.approve', 'offers.reject', 'offers.print', 'offers.export',
                'plans.view', 'addons.view', 'features.view',
            ],
            'Receptionist' => [
                'dashboard.view',
                'front_desk.view', 'front_desk.checkin', 'front_desk.checkout', 'front_desk.quick_actions', 'front_desk.manage_addons',
                'checkins.view', 'checkins.view_branch', 'checkins.create', 'checkins.update', 'checkins.print',
                'invitations.view', 'invitations.view_branch', 'invitations.create', 'invitations.update', 'invitations.redeem', 'invitations.print',
                'members.view', 'members.view_branch', 'members.create', 'members.update', 'members.print',
                'subscriptions.view', 'subscriptions.view_branch', 'subscriptions.create', 'subscriptions.renew', 'subscriptions.print',
                'freezes.view', 'freezes.view_branch', 'freezes.create', 'freezes.print',
                'member_addons.view', 'member_addons.view_branch', 'member_addons.create', 'member_addons.deduct', 'member_addons.renew', 'member_addons.print',
                'member_notes.view', 'member_notes.view_branch', 'member_notes.create', 'member_notes.print',
                'member_calls.view', 'member_calls.view_branch', 'member_calls.create', 'member_calls.update',
                'member_followups.view', 'member_followups.view_branch', 'member_followups.create', 'member_followups.update', 'member_followups.close',
                'leads.view', 'leads.view_own', 'leads.create', 'leads.log_activity',
                'plans.view', 'addons.view', 'classes.view', 'classes.view_branch',
                'payments.view', 'payments.view_branch', 'payments.create', 'payments.print',
                'invoices.view', 'invoices.view_branch', 'invoices.print',
                'cash_registers.view', 'cash_registers.view_own', 'cash_registers.create', 'cash_registers.close', 'cash_registers.print',
            ],
            'Accountant' => [
                'dashboard.view', 'dashboard.view_financials',
                'reports.view', 'reports.finance', 'reports.addons', 'reports.print', 'reports.export',
                'members.view', 'members.view_branch',
                'subscriptions.view', 'subscriptions.view_branch', 'subscriptions.print', 'subscriptions.export',
                'member_addons.view', 'member_addons.view_branch', 'member_addons.export',
                'member_calls.view', 'member_calls.view_branch', 'member_calls.export',
                'member_followups.view', 'member_followups.view_branch',
                'payments.view', 'payments.view_branch', 'payments.create', 'payments.update', 'payments.mark_paid', 'payments.refund', 'payments.print', 'payments.export',
                'invoices.view', 'invoices.view_branch', 'invoices.create', 'invoices.update', 'invoices.print', 'invoices.export',
                'cash_registers.view', 'cash_registers.view_branch', 'cash_registers.update', 'cash_registers.close', 'cash_registers.print', 'cash_registers.export',
                'expenses.view', 'expenses.view_branch', 'expenses.create', 'expenses.update', 'expenses.delete', 'expenses.print', 'expenses.export',
                'plans.view', 'addons.view',
            ],
            'Trainer' => [
                'dashboard.view',
                'members.view', 'members.view_own', 'members.print',
                'member_addons.view', 'member_addons.view_own', 'member_addons.deduct', 'member_addons.print',
                'member_notes.view', 'member_notes.view_own', 'member_notes.create', 'member_notes.update', 'member_notes.print',
                'member_calls.view', 'member_calls.view_own', 'member_calls.create',
                'member_followups.view', 'member_followups.view_own', 'member_followups.create', 'member_followups.close',
                'classes.view', 'classes.view_own', 'classes.create', 'classes.update', 'classes.print',
                'addons.view',
            ],
            'Sales' => [
                'dashboard.view',
                'members.view', 'members.view_own', 'members.create', 'members.update',
                'subscriptions.view', 'subscriptions.view_own', 'subscriptions.create', 'subscriptions.renew', 'subscriptions.print',
                'member_addons.view', 'member_addons.view_own', 'member_addons.create',
                'member_calls.view', 'member_calls.view_own', 'member_calls.create', 'member_calls.update',
                'member_followups.view', 'member_followups.view_own', 'member_followups.create', 'member_followups.update', 'member_followups.close', 'member_followups.assign',
                'members.reassign_owner',
                'leads.view', 'leads.view_own', 'leads.create', 'leads.update', 'leads.log_activity', 'leads.convert',
                'pipeline_board.view', 'pipeline_board.move',
                'offers.view', 'offers.view_own', 'offers.create', 'offers.update', 'offers.print',
                'plans.view', 'addons.view',
            ],
        ];
    }

    /**
     * Build a roles -> permissions map for template cloning inside the Role Permission Builder.
     *
     * @return array<string, list<string>>
     */
    public static function rolesPermissionMap(): array
    {
        $map = [];
        $roles = Role::query()->with('permissions:id,name')->orderBy('id')->get();
        foreach ($roles as $role) {
            $map[$role->name] = $role->permissions->pluck('name')->values()->all();
        }

        return $map;
    }

    /**
     * @param  list<array<string, mixed>>  $actions
     * @return array<string, mixed>
     */
    private static function section(
        string $key,
        string $icon,
        string $titleAr,
        string $titleEn,
        string $descAr,
        string $descEn,
        string $risk,
        array $actions,
    ): array {
        $all = array_column($actions, 'key');
        $view = array_values(array_column(array_filter($actions, static fn (array $a): bool => $a['tier'] === 'view'), 'key'));
        $operate = array_values(array_column(array_filter($actions, static fn (array $a): bool => in_array($a['tier'], ['view', 'operate'], true)), 'key'));

        return [
            'key' => $key,
            'icon' => $icon,
            'title_ar' => $titleAr,
            'title_en' => $titleEn,
            'desc_ar' => $descAr,
            'desc_en' => $descEn,
            'risk' => $risk,
            'actions' => $actions,
            'all_permissions' => $all,
            'presets' => [
                'view' => $view,
                'operate' => $operate,
                'full' => $all,
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function act(
        string $key,
        string $tier,
        string $titleAr,
        string $titleEn,
        string $descAr,
        string $descEn,
        string $risk = 'standard',
        string $riskNoteAr = '',
        string $riskNoteEn = '',
    ): array {
        return [
            'key' => $key,
            'tier' => $tier,
            'title_ar' => $titleAr,
            'title_en' => $titleEn,
            'desc_ar' => $descAr,
            'desc_en' => $descEn,
            'risk' => $risk,
            'risk_note_ar' => $riskNoteAr,
            'risk_note_en' => $riskNoteEn,
        ];
    }
}
