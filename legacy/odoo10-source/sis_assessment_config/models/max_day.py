from odoo import fields, models, api
from lxml import etree
from odoo.exceptions import ValidationError


class MaxDayAssessmentConfig(models.Model):
    _name = 'sis.assessment.config.max_day'
    _inherit = 'mail.thread'
    _rec_name = 'asessment_purpose_id'
    _description = "Konfigurasi Maksimal Hari"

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
    days_options = fields.Selection(string='Batas Waktu',
                                    selection=[('register', 'Permohonan'),
                                               ('cancel', 'Pembatalan')],
                                    required=True, track_visibility='onchange')
    max_days = fields.Integer(string='Maksimal Hari', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    _sql_constraints = [
        ('metode_uji_skema_cert_uniq', 'unique(asessment_purpose_id,skema_sertifikasi_id,days_options,active)',
         'Hanya boleh 1 opsi untuk satu skema sertifikasi dan satu tujuan asesmen dan maksimal hari')
    ]

    # @api.onchange('max_days')
    # def _verify_valid_max_days(self):
    #     if self.max_days < 0:
    #         return {
    #             # 'value': {
    #             #     'seats': len(self.attendee_ids) or 1  # mengisi field seats dengan nilai jumlah peserta atau 1
    #             # },
    #             'warning': {
    #                 'title': "Nilai Maksimal Hari Salah",  # judul pop up
    #                 'message': "Jumlah Maksimal Hari Tidak Boleh Negatif"  # pesan pop up
    #             }
    #         }

    @api.constrains('max_days')
    def _cek_max_days(self):
        for r in self:
            if r.max_days < 0:
                raise ValidationError("Jumlah Maksimal Hari Tidak Boleh Negatif")

    @api.onchange('bidang_uji_id')
    def _onchange_bidang_uji_id(self):
        self.skema_sertifikasi_id = False
        if self.bidang_uji_id:
            domain = [('bidang_uji', '=', self.bidang_uji_id.id)]
            return {'domain': {'skema_sertifikasi_id': domain}}

    def fields_view_get(self, view_id=None, view_type='form', toolbar=False, submenu=False):
        result = super(MaxDayAssessmentConfig, self).fields_view_get(view_id=view_id, view_type=view_type,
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
