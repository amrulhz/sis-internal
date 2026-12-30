# -*- coding: utf-8 -*-
{
    'name': "Notifikasi - Sistem Informasi Sertifikasi",

    'summary': """
        Modul notifkasi sistem informasi sertifikasi""",

    'description': """
        Modul notifikasi digunakan untuk mengorganisasikan data-data terkait notifikasi di sistem informasi sertifikasi
    """,

    'author': "Lembaga Sertifikasi Profesi Perbankan",
    'website': "http://www.lspp.or.id",

    # Categories can be used to filter modules in modules listing
    'application': True,
    'category': 'Course',
    'version': '0.1.1',

    # any module necessary for this one to work correctly
    'depends': ['base', 'mail', 'web', 'sis_kontak'],

    # always loaded
    'data': [
        'security/security.xml',
        'security/ir.model.access.csv',        
        'views/views.xml',
        'views/templates.xml',
    ],
    # only loaded in demonstration mode
    'demo': [
        'demo/demo.xml',
    ],
}