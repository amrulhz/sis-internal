# -*- coding: utf-8 -*-

import locale
import base64
from odoo import api, fields, models
from datetime import datetime

class HasilUjiWizard(models.TransientModel):
    _name = 'sis.kegiatan.hasil_uji.wizard'

    def _default_kegiatan(self):
        return self.env['sis.kegiatan'].browse(self._context.get('active_id'))
    
    kegiatan = fields.Many2one('sis.kegiatan', string="Kegiatan", required=True)
    bidang_uji = fields.Many2one('sis.md.bidang_uji', string="Bidang Uji", required=True)
    metode_uji = fields.Many2one('sis.md.metode_uji', string="Metode Uji", required=True)
    sesi = fields.Many2one('sis.kegiatan.sesi', string="Sesi")
    asesor1 = fields.Many2one('sis.kontak.partner', string="Asesor 1")
    asesor2 = fields.Many2one('sis.kontak.partner', string="Asesor 2")
    state = fields.Selection([
        ('not_competent', 'Belum Kompeten'),
        ('competent', 'Kompeten'),
        ('absen', 'Absen'),
        ('rescheduled', 'Dijadwalkan Ulang'),
        ('not_continued', 'Tidak Dilanjutkan'),
        ('abort', 'Gugur'),
        ('all', 'Semua hasil')], string="Status Hasil Uji")

    @api.onchange('kegiatan')
    def onchange_kegiatan(self):
        if self.kegiatan:
            bidang_uji = []
            sesi_uji = []
            metode_uji = []
            skemas = self.env['sis.kegiatan.skema_sertifikasi'].search([('kegiatan', '=', self.kegiatan.id)])
            sesis = self.env['sis.kegiatan.sesi'].search([('kegiatan', '=', self.kegiatan.id)])
            for skema in skemas:
                bidang_uji.append(skema.bidang_uji.id)
                metode_uji.append(skema.metode_uji.id)
            
            for sesi in sesis:
                sesi_uji.append(sesi.id)
            
            return {'domain': {'bidang_uji': [('id', 'in', list(set(bidang_uji)))], 'sesi': [('id', 'in', list(set(sesi_uji)))], 'metode_uji': [('id', 'in', list(set(metode_uji)))]}}
        else:
            return {'domain': {'bidang_uji': [], 'sesi': [], 'metode_uji':[]}}

    @api.onchange('sesi')
    def onchange_sesi(self):
        if self.sesi:
            asesor1 = []
            asesor2 = []
            asesors = self.env['sis.kegiatan.sesi'].search([('kegiatan', '=', self.kegiatan.id),('id', '=', self.sesi.id)], limit=1)
            for asesor in asesors:
                asesor1.append(asesor.asesor_1.id)
                asesor2.append(asesor.asesor_2.id)

            return {'domain': {'asesor1': [('id', 'in', list(set(asesor1)))], 'asesor2': [('id', 'in', list(set(asesor2)))]}}
        else:
            return {'domain': {'asesor1': [], 'asesor2': []}}

    @api.multi
    def check_report(self):
        data = {}
        data['form'] = self.read(['kegiatan', 'bidang_uji', 'state', 'asesor1', 'asesor2', 'metode_uji'])[0]
        return self.print_report(data)

    def print_report(self, data):
        data['form'].update(self.read(['kegiatan', 'bidang_uji', 'state', 'asesor1', 'asesor2', 'metode_uji'])[0])
        print(data['form'])
        return self.env['report'].get_action(self, 'sis_kegiatan_test.report_sk_komite', data=data)
    
    # def _send_report(self):
    #     pdf = self.env['report'].sudo().get_pdf([invoice.id], 'sis_kegiatan_test.report_sk_komite')
    #     self.env['ir.attachment'].create({
    #         'name': 'Laporan SK komite',
    #         'type': 'binary',
    #         'datas': base64.encodestring(pdf),
    #         'res_model': 'report.sis_kegiatan_test.report_sk_komite',
    #         'res_id': invoice.id,
    #         'mimetype': 'application/x-pdf'
    #     })

class HasilUjiPICWizard(models.TransientModel):
    _name = 'sis.kegiatan.hasil_uji_pic.wizard'

    def _default_kegiatan(self):
        return self.env['sis.kegiatan'].browse(self._context.get('active_id'))
    
    kegiatan = fields.Many2one('sis.kegiatan', string="Kegiatan", required=True)
    institusi = fields.Many2one('sis.kontak.institusi', string="Institusi", required=True)
    bidang_uji = fields.Many2one('sis.md.bidang_uji', string="Bidang Uji", required=True)
    skema_sertifikasi = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi")
    penanggung_jawab = fields.Many2one('sis.kontak.pic_institusi', string="Penanggung Jawab")

    @api.onchange('kegiatan')
    def _onchange_kegiatan(self):
        if self.kegiatan:
            bidang_uji = []
            skema_uji = []
            skemas = self.env['sis.kegiatan.skema_sertifikasi'].search([('kegiatan', '=', self.kegiatan.id)])
            for skema in skemas:
                bidang_uji.append(skema.bidang_uji.id)
                skema_uji.append(skema.skema_sertifikasi.id)

            institusi = []
            pesertas = self.env['sis.kegiatan.peserta'].search([('kegiatan', '=', self.kegiatan.id)])
            for peserta in pesertas:
                institusi.append(peserta.registered_by.id)
            return {'domain': {'institusi': [('id', 'in', list(set(institusi)))], 'bidang_uji': [('id', 'in', list(set(bidang_uji)))], 'skema_sertifikasi': [('id', 'in', list(set(skema_uji)))]}}
        else:
            return {'domain': {'institusi': [], 'bidang_uji': [], 'skema_sertifikasi': []}}

    @api.onchange('institusi')
    def _onchange_institusi(self):
        if self.institusi:
            return {'domain': {'penanggung_jawab': [('institusi', '=', self.institusi.id)]}}
        else:
            return {'domain': {'penanggung_jawab': []}}
    
    @api.multi
    def check_report(self):
        data = {}
        data['form'] = self.read(['kegiatan', 'bidang_uji', 'institusi'])[0]
        return self.print_report(data)

    def print_report(self, data):
        data['form'].update(self.read(['kegiatan', 'bidang_uji', 'institusi'])[0])
        return self.env['report'].get_action(self, 'sis_kegiatan_test.report_hasil_uji_pic', data=data)