# -*- coding: utf-8 -*-
{
    'name': "Master Data - Sistem Informasi Sertifikasi",

    'summary': """
        Modul master data sistem informasi sertifikasi""",

    'description': """
        Modul master data digunakan untuk mengorganisasikan data-data inti terkait Sistem Informasi Sertifikasi, seperti:\n
        - Data Bidang Uji\n
        - Data Metode Uji\n
        - Data Skema Sertifikasi\n 
        - Data Status Pembayaran\n
        - Data Tempat Uji Kompetensi (TUK)\n
        - Data Tipe Institusi\n
        - Data Tipe Peserta Uji (Asesi)\n
        
    """,

    'author': "Lembaga Sertifikasi Profesi Perbankan",
    'website': "http://www.lspp.or.id",

    # Categories can be used to filter modules in modules listing
    'application': True,
    'auto_install': True,
    'category': 'Course',
    'version': '1.0.1',

    # any module necessary for this one to work correctly
    'depends': ['base', 'mail', 'web'],

    # always loaded
    'data': [
        'security/security.xml',
        'security/ir.model.access.csv',
        'views/views.xml',
        'views/res_company.xml',
        'views/web_ext.xml',
        'views/templates.xml',
        'views/tuk.xml',
        'views/surveilan.xml',
        'views/assessment.xml',
        'views/res_users_view.xml'
        #'views/ir_sequence.xml',
    ],
    # only loaded in demonstration mode
    'demo': [
        'demo/demo.xml',
    ],
}