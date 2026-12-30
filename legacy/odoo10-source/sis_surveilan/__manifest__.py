# -*- coding: utf-8 -*-
{
    'name': "E-Surveilan",

    'summary': """
        E-Surveilan""",

    'description': """
        Modul E-Surveilan digunakan untuk mengorganisasikan data-data terkait E-Surveilan di sistem informasi sertifikasi
    """,

    'author': "Lembaga Sertifikasi Profesi Perbankan",
    'website': "http://www.lspp.or.id",

    # Categories can be used to filter modules in modules listing
    'application': True,
    'category': 'LSPP',
    'version': '0.1.1',

    # any module necessary for this one to work correctly
    'depends': ['base', 'mail', 'web', 'sis_master_data', 'sis_kontak', 'sis_kegiatan', 'sis_test'],

    # always loaded
    'data': [
        'security/security.xml',
        'security/ir.model.access.csv',
        'views/view.xml',

    ],
    # only loaded in demonstration mode
}