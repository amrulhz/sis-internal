# -*- coding: utf-8 -*-
{
    'name': "Assessment - Sistem Informasi Sertifikasi",

    'summary': """
        Modul assessment sistem informasi sertifikasi""",

    'description': """
        Modul assessment digunakan untuk mengorganisasikan data-data terkait assessment di sistem informasi sertifikasi
    """,

    'author': "Lembaga Sertifikasi Profesi Perbankan",
    'website': "http://www.lspp.or.id",

    # Categories can be used to filter modules in modules listing
    'application': True,
    'category': 'Course',
    'version': '0.1.1',

    # any module necessary for this one to work correctly
    'depends': ['base', 'mail', 'web', 'sis_kegiatan', 'sis_master_data', 'sis_kontak'],

    # always loaded
    'data': [
        'security/security.xml',
        'security/ir.model.access.csv',        
        'views/views.xml',
        'views/templates.xml',
        'views/sis_kontak.xml',
        #'reports/report_fr_ia_08.xml',
        #'reports/report_fr_apl_01.xml',
        #'reports/report_fr_apl_02.xml',
        #'reports/report_view.xml',
    ],
    # only loaded in demonstration mode
    'demo': [
        'demo/demo.xml',
    ],
}