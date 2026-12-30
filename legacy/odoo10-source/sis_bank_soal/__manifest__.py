# -*- coding: utf-8 -*-
{
    'name': "Bank Soal - Sistem Informasi Sertifikasi",

    'summary': """
        Modul bank soal sistem informasi sertifikasi""",

    'description': """
        Modul soal digunakan untuk mengorganisasikan data-data pertanyaan terkait Sistem Informasi Sertifikasi, seperti:\n
        - Data Pertanyaan\n
        - Data Jawaban\n
        - Data Waktu Uji\n
        - Data Tipe Pertanyaan\n
    """,

    'author': "Lembaga Sertifikasi Profesi Perbankan",
    'website': "http://www.lspp.or.id",

    # Categories can be used to filter modules in modules listing
    'application': True,
    #'auto_install': True,
    'category': 'Course',
    'version': '0.1.6',

    # any module necessary for this one to work correctly
    'depends': ['sis_master_data', 'sis_kontak'],

    # always loaded
    'data': [
        'security/security.xml',
        'security/ir.model.access.csv',
        'views/views.xml',
        'views/wizard_views.xml',
        'views/templates.xml',
    ],
    # only loaded in demonstration mode
    'demo': [
        'demo/demo.xml',
    ],
}