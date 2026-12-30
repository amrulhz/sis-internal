# -*- coding: utf-8 -*-
{
    'name': "Kontak - Sistem Informasi Sertifikasi",

    'summary': """
        Modul data kontak sistem informasi sertifikasi""",

    'description': """
        Modul master data digunakan untuk mengorganisasikan data-data kontak terkait Sistem Informasi Sertifikasi, seperti:\n
        - Data Institusi\n
        - Data Peserta Uji (Asesi)\n
        - Data Penguji (Asesor)\n
        
    """,

    'author': "Lembaga Sertifikasi Profesi Perbankan",
    'website': "http://www.lspp.or.id",

    # Categories can be used to filter modules in modules listing
    'application': True,
    'auto_install': False,
    'category': 'Course',
    'version': '0.4.1',

    # any module necessary for this one to work correctly
    'depends': ['sis_master_data'],

    # always loaded
    'data': [
        'security/security.xml',
        'security/ir.model.access.csv',
        'views/views.xml',
        'views/templates.xml',
        'data/sequences.xml'
    ],
    # only loaded in demonstration mode
    'demo': [
        'demo/demo.xml',
    ],
}