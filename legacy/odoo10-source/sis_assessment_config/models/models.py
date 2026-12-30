# -*- coding: utf-8 -*-

from odoo import models, fields, api
from lxml import etree


class SignAssessmentConfig(models.Model):
    _name = 'sis.assessment.config.sign'
    _inherit = 'mail.thread'
    _rec_name = 'asessment_purpose_id'
    _description = "Konfigurasi Tanda tangan"

    asessment_purpose_id = fields.Many2one(
        comodel_name='sis.md.tujuan_asesmen',
        string="Tujuan Asesmen", ondelete='restrict', track_visibility='onchange',
        required=True)
    bidang_uji_id = fields.Many2one(
        comodel_name='sis.md.bidang_uji',
        string="Bidang Uji", ondelete='restrict', track_visibility='onchange',
        required=True)
    skema_sertifikasi_id = fields.Many2one(
        comodel_name='sis.md.skema_sertifikasi',
        string="Skema Sertifikasi", ondelete='restrict', track_visibility='onchange',
        required=True)
    signature_options = fields.Selection(string='Tanda Tangan',
                                         selection=[('digital', 'Tanda Tangan Elektronik'),
                                                    ('wet', 'Tanda Tangan Basah'), ],
                                         required=True, track_visibility='onchange')
    notes = fields.Html(string='Catatan', required=False, track_visibility='onchange', )
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    _sql_constraints = [
        ('metode_uji_skema_cert_uniq', 'unique(asessment_purpose_id,skema_sertifikasi_id,active)',
         'Hanya boleh 1 opsi untuk satu skema sertifikasi dan satu tujuan asesmen!'),
    ]

    @api.onchange('bidang_uji_id')
    def _onchange_bidang_uji_id(self):
        self.skema_sertifikasi_id = False
        if self.bidang_uji_id:
            domain = [('bidang_uji', '=', self.bidang_uji_id.id)]
            return {'domain': {'skema_sertifi   kasi_id': domain}}

    def fields_view_get(self, view_id=None, view_type='form', toolbar=False, submenu=False):
        result = super(SignAssessmentConfig, self).fields_view_get(view_id=view_id, view_type=view_type,
                                                                   toolbar=toolbar,
                                                                   submenu=submenu)
        if view_type == 'form':
            doc = etree.XML(result['arch'])
            create_date = doc.xpath("//field[@name='create_date']")
            if create_date:
                create_date[0].set("string", "Dibuat")
                # result['arch'] = etree.tostring(doc, encoding='unicode')

            create_uid = doc.xpath("//field[@name='create_uid']")
            if create_uid:
                create_uid[0].set("string", "Dibuat Oleh")

            write_date = doc.xpath("//field[@name='write_date']")
            if write_date:
                write_date[0].set("string", "Terakhir Diubah")
                # result['arch'] = etree.tostring(doc, encoding='unicode')

            write_uid = doc.xpath("//field[@name='write_uid']")
            if write_uid:
                write_uid[0].set("string", "Terakhir Diubah Oleh")

            if create_date or create_uid or write_date or write_uid:
                result['arch'] = etree.tostring(doc, encoding='unicode')

        return result
