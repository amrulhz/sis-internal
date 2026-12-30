from odoo import models, fields, api

class Kegiatan(models.Model):
    _inherit = 'sis.kegiatan.peserta'

    @api.onchange('metode_uji')
    def _onchange_metode_uji_directur(self):
        if self.metode_uji == 'E-Test':
            pekerjaan = self.env['sis.kontak.pekerjaan'].sudo().search([('jabatan', '=ilike', 'Direktur Bidang Sertifikasi & Surveilan')])
            for each in pekerjaan:
                if (each.institusi.alias).lower() == 'lspp':
                    self.asesor_1 = each.partner.id

    @api.onchange('skema_sertifikasi', 'metode_uji')
    def _get_domain_asesor(self):
        if self.skema_sertifikasi:
            skema_sertifikasi_id = self.skema_sertifikasi.skema_sertifikasi.id
            sertifikat = self.env['sis.test.sertifikat'].search([('jenis_sertifikat', '=', 'metodologi'),
                                                                 ('state', '=', 'released'),
                                                                 ('active', '=', True),
                                                                 ('skema_sertifikasi', '=', skema_sertifikasi_id)])
            asesor_id = []
            for each in sertifikat:
                if each.peserta_uji.category == 'asesor':
                    asesor_id.append(each.peserta_uji.id)

            asesor_domain = [('id', 'in', asesor_id)]
            domain = {
                    'asesor_1': asesor_domain,
                    'asesor_2': asesor_domain
                }
            return {'domain': domain}