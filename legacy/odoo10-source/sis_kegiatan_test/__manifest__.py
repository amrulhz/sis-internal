# -*- coding: utf-8 -*-
{
    'name': "Kegiatan Test - Sistem Informasi Sertifikasi",

    'summary': """
        Modul penghubung antara data kegiatan dan data test (hasil uji) sistem informasi sertifikasi""",

    'description': """
        Modul penghubung antara data kegiatan dan data test (hasil uji) terkait Sistem Informasi Sertifikasi
        
    """,

    'author': "Lembaga Sertifikasi Profesi Perbankan",
    'website': "http://www.lspp.or.id",

    # Categories can be used to filter modules in modules listing
    'application': False,
    'auto_install': True,
    'category': 'Course',
    'version': '1.0.0',

    # any module necessary for this one to work correctly
    'depends': ['sis_kegiatan','sis_test','sis_master_data','sis_kontak'],

    # always loaded
    'data': [
        #'security/security.xml',
        #'security/ir.model.access.csv',
        'views/views.xml',
        'views/templates.xml',
        'reports/report_sk_komite.xml',
        'reports/report_hasil_uji_pic.xml',
        'reports/report_view.xml',
        'wizards/wizards_view.xml'
    ],
    # only loaded in demonstration mode
    'demo': [
        'demo/demo.xml',
    ],
}