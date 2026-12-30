# -*- coding: utf-8 -*-
{
    'name': "API - Sistem Informasi Sertifikasi",

    'summary': """
        Modul api sistem informasi sertifikasi""",

    'description': """
        Modul api digunakan untuk mengorganisasikan endpoint-endpoint yang digunakan di front end sistem informasi sertifikasi
    """,

    'author': "Lembaga Sertifikasi Profesi Perbankan",
    'website': "http://www.lspp.or.id",

    # Categories can be used to filter modules in modules listing
    'application': True,
    'category': 'Course',
    'version': '0.1.1',

    # any module necessary for this one to work correctly
    'depends': ['base'],

    # always loaded
    'data': [
        'views/templates.xml',
    ],
}