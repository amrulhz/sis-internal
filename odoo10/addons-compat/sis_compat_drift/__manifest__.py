# -*- coding: utf-8 -*-
{
    'name': 'SIS Compatibility Drift Patch',
    'version': '10.0.1.0.0',
    'summary': 'Bridges schema drift between 2026-11-10 DB dump and legacy Odoo 10 source snapshot',
    'category': 'Hidden',
    'author': 'Local Compat Patch',
    'depends': [
        'base',
        'mail',
        'sis_master_data',
        'sis_kontak',
        'sis_kegiatan',
        'sis_kegiatan_test',
        'sis_bank_soal',
        'sis_test',
        'sis_invoice',
    ],
    # ACL rules for sis.md.keterangan and sis.md.assessment_question
    # already exist in the restored ir_model_access table.
    'data': [],
    'installable': True,
    'auto_install': False,
    'application': False,
}
