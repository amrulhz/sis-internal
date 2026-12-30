# -*- coding: utf-8 -*-
{
    'name': "Test - Sistem Informasi Sertifikasi",

    'summary': """
        Modul test sistem informasi sertifikasi""",

    'description': """
        Modul test digunakan untuk mengorganisasikan data-data inti terkait Sistem Informasi Sertifikasi, seperti:\n
        - Data Hasil Uji\n 
        - Data Sertifikat\n
        
    """,

    'author': "Lembaga Sertifikasi Profesi Perbankan",
    'website': "http://www.lspp.or.id",

    # Categories can be used to filter modules in modules listing
    'application': True,
    'auto_install': True,
    'category': 'Course',
    'version': '1.2.3',

    # any module necessary for this one to work correctly
    'depends': ['sis_master_data', 'sis_kontak', 'sis_kegiatan', 'sis_assessment'],

    # always loaded
    'data': [
        'security/security.xml',
        'security/ir.model.access.csv',
        'views/views.xml',
        'data/sequences.xml',
        'data/ir_parameter.xml',
        'wizard/wizard_view.xml',
        'views/email_notifikasi_sertifikat_asesi.xml',
        'views/ir_cron_set_expiry_certificate.xml',
        'views/automation_certificate_rule.xml',
        #'report/report_view.xml',
        #'report/print_sk_komite.xml',
        'views/transkrip.xml',
    ],
    # only loaded in demonstration mode
    'demo': [
        'demo/demo.xml',
    ],
}