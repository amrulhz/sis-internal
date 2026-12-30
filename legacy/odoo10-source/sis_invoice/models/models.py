# -*- coding: utf-8 -*-

from odoo import models, fields, api, _
from datetime import datetime, timedelta, date
from odoo.tools import DEFAULT_SERVER_DATETIME_FORMAT
import base64
import math
from odoo.exceptions import ValidationError

class Invoice(models.Model):
    _name = 'sis.invoice'
    _inherit = 'mail.thread'
    _description = 'Tagihan'
    _order = 'tanggal_tagihan'

    def _mapping_local_month(self, local_date):
        local_date = str(local_date).replace("January", "Januari")
        local_date = str(local_date).replace("February", "Februari")
        local_date = str(local_date).replace("March", "Maret")
        local_date = str(local_date).replace("May", "Mei")
        local_date = str(local_date).replace("June", "Juni")
        local_date = str(local_date).replace("July", "Juli")
        local_date = str(local_date).replace("August", "Agustus")
        local_date = str(local_date).replace("October", "Oktober")
        local_date = str(local_date).replace("December", "Desember")
        return local_date

    def _get_default_currency_id(self):
        return self.env.user.company_id.currency_id.id

    def _get_default_tax(self):
        tax = self.env['sis.invoice.pajak'].search([('active', '=', True)])
        if tax[0] is not None:
            persen_pajak = tax[0].persen_pajak
        else:
            persen_pajak = 0
        return persen_pajak

    def terbilang_(self, n):
        satuan = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas']
        if n >= 0 and n <= 11:
            hasil = [satuan[n]]
        elif n >= 12 and n <= 19:
            hasil = self.terbilang_(n % 10) + ['Belas']
        elif n >= 20 and n <= 99:
            hasil = self.terbilang_(n / 10) + ['Puluh'] + self.terbilang_(n % 10)
        elif n >= 100 and n <= 199:
            hasil = ['Seratus'] + self.terbilang_(n - 100)
        elif n >= 200 and n <= 999:
            hasil = self.terbilang_(n / 100) + ['Ratus'] + self.terbilang_(n % 100)
        elif n >= 1000 and n <= 1999:
            hasil = ['Seribu'] + self.terbilang_(n - 1000)
        elif n >= 2000 and n <= 999999:
            hasil = self.terbilang_(n / 1000) + ['Ribu'] + self.terbilang_(n % 1000)
        elif n >= 1000000 and n <= 999999999:
            hasil = self.terbilang_(n / 1000000) + ['Juta'] + self.terbilang_(n % 1000000)
        else:
            hasil = self.terbilang_(n / 1000000000) + ['Milyar'] + self.terbilang_(n % 100000000)
        return hasil

    def _generate_terbilang(self, n):
        if n == 0:
            return 'nol'
        t = self.terbilang_(n)
        while '' in t:
            t.remove('')
        return ' '.join(t)

    name = fields.Char(string="Name", readonly=True, store=True, compute='_get_name', track_visibility='onchange')
    category = fields.Selection([
        ('pendaftaran', 'Pendaftaran'),
        ('cus', 'Cetak Ulang Sertifikat')
    ], string="Kategori Transaksi", default='pendaftaran')
    reason = fields.Text(string="Catatan", track_visibility='onchange', help="Catatan kenapa cetak ulang sertifikat?")
    kegiatan = fields.Many2one('sis.kegiatan', string="Kegiatan", track_visibility='onchange', domain="[('active','=',True), ('state','=','approved')]")
    sesi = fields.Many2one('sis.kegiatan.sesi', string="Sesi", track_visibility='onchange')
    skema_sertifikasi = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", track_visibility='onchange', domain="[('active','=',True)]")
    bidang_uji = fields.Many2one('sis.md.bidang_uji', string="Bidang Uji", ondelete='restrict', track_visibility='onchange', required=True, domain="[('active','=',True)]")
    kota = fields.Many2one('sis.md.kota', string='Kota', readonly=True, store=True, compute='_get_kota', ondelete='restrict', track_visibility='onchange')
    tuk = fields.Many2one('sis.md.tuk', string="Tempat Uji Kompetensi", readonly=True, store=True, compute='_get_tuk', ondelete='restrict', track_visibility='onchange')
    tanggal_uji = fields.Datetime(string="Tanggal Uji", readonly=True, store=True, compute='_get_tanggal_uji', track_visibility='onchange')
    waktu_uji = fields.Char(string="Waktu Uji", compute="_get_waktu_uji", track_visibility='onchange')
    tipe_pembayaran = fields.Selection([('pribadi', 'Pribadi'), ('perusahaan', 'Perusahaan')], string="Tipe Pembayaran", track_visibility='onchange', required=True)
    customer = fields.Many2one('sis.kontak.partner', string="Customer (Pribadi)", ondelete='restrict', track_visibility='onchange', domain="[('active','=',True)]")
    institusi = fields.Many2one('sis.kontak.institusi', string="Institusi", ondelete='restrict', track_visibility='onchange', domain="[('active','=',True)]")
    pic = fields.Many2one('sis.kontak.pic_institusi', string="PIC (Perusahaan)", ondelete='restrict', track_visibility='onchange', domain="[('active','=',True)]")
    skema_pajak = fields.Many2one('sis.invoice.skema_pajak', string="Skema Pajak", ondelete='restrict', track_visibility='onchange', domain="[('active','=',True)]")
    nomor_invoice = fields.Char(string="Nomor Invoice", readonly=True, store=True, compute='_get_nomor_invoice', track_visibility='onchange')
    tanggal_tagihan = fields.Datetime(string="Tanggal Tagihan", track_visibility='onchange', required=True)
    tanggal_jatuh_tempo = fields.Datetime(string="Tanggal Jatuh Tempo", track_visibility='onchange', required=True)
    #persen_pajak = fields.Float(string="Persen Pajak", default=_get_default_tax, readonly=True, store=True)
    persen_pajak = fields.Float(string="PPn (%)", compute='_get_tax', readonly=True, store=True)
    currency_id = fields.Many2one('res.currency', 'Mata Uang', default=_get_default_currency_id, required=True)
    total_sebelum_pajak = fields.Monetary(currency_field='currency_id', string="Total Sebelum Pajak", track_visibility='always')
    total_pajak = fields.Monetary(currency_field='currency_id', string="PPn", readonly=True, store=True, compute='_get_total_pajak', track_visibility='always')
    diskon = fields.Monetary(currency_field='currency_id', string="Diskon", default=0, track_visibility='always')
    biaya_admin = fields.Monetary(currency_field='currency_id', string="Biaya Admin Tambahan", default=0, track_visibility='always')
    total_setelah_pajak = fields.Monetary(currency_field='currency_id', string="Total", readonly=True, store=True, compute='_get_total_setelah_pajak', track_visibility='always')
    terbilang = fields.Text(string="Terbilang", compute='_get_terbilang', track_visibility='onchange')
    bank = fields.Char(string="Bank", track_visibility='onchange')
    state = fields.Selection([
        ('draft', 'Draft'),
        ('open', 'Tagihan Terkirim'),
        ('paid', 'Lunas'),
        ('cancelled', 'Dibatalkan')
    ], string="Status", readonly=True, copy=False, default='draft')
    ditagihkan_berdasarkan = fields.Selection([
        ('bidang', 'Per Bidang Kompetensi'),
        ('skema', 'Per Skema Sertifikasi (Level)')
    ], string="Ditagihkan berdasarkan", copy=False, default='bidang')    
    rincian_invoices = fields.One2many('sis.invoice.rincian', 'invoice', string="Rincian Invoice", track_visibility='onchange')
    peserta_invoices = fields.One2many('sis.invoice.peserta', 'invoice', string="Rincian Peserta", track_visibility='onchange')
    pembayaran_invoices = fields.One2many('sis.invoice.pembayaran', 'invoice', string="Pembayaran", track_visibility='onchange')
    konfirmasi_pembayaran_count = fields.Monetary(currency_field='currency_id', compute='_konfirmasi_pembayaran_count', string='# Konfirmasi')
    pph = fields.Float(string="PPh", readonly=True, store=True, compute='_get_pph', track_visibility='onchange')
    #kode_pajak = fields.Char(string="Kode Pajak", track_visibility='onchange')
    no_urut = fields.Char(string='Nomor Urut', readonly=True, size=5, track_visibility='onchange')
    jumlah_peserta = fields.Integer(string="Jumlah Peserta", compute='_get_jumlah_peserta', track_visibility='onchange')
    biaya_per_batch = fields.Boolean(string='Biaya per Batch?', default=False, required=True, help="Buat menjadi True apabila biaya yang akan dimasukkan adalah biaya per batch")
    
    # Field tipe_transaksi,ast_tanggal_tagihan,ast_tanggal_jatuh_tempo untuk keperluan AST
    tipe_transaksi = fields.Char(string="Tipe Transaksi", track_visibility='onchange', default='IV', required=True)
    ast_tanggal_tagihan = fields.Char(string="AST Tanggal Tagihan", compute='_get_ast_tgl_tagihan', store=True)
    ast_tanggal_jatuh_tempo = fields.Char(string="AST Tanggal Jatuh Tempo", compute='_get_ast_tgl_jatuh_tempo', store=True)
    
    ## untuk keperluan log berapa kali Invoice dikirim
    qty_invoice_sent = fields.Integer(string="Total invoice dikirim", readonly=True, store=True, track_visibility='onchange')
    invoice_sent_to = fields.Char(string="Invoice dikirim ke", readonly=True, store=True, track_visibility='onchange')
    invoice_sent_date = fields.Char(string="Invoice dikirim pada", readonly=True, store=True, track_visibility='onchange')

    # value berdasarkan keperluan config invoice
    name1 = fields.Char(string="Nama 1")
    role1 = fields.Char(string="Role 1")
    name2 = fields.Char(string="Nama 2")
    role2 = fields.Char(string="Role 2")
    limit1 = fields.Monetary(string="Limit", currency_field='currency_id')

    # field baru berdasarkan CR 20260401
    dasar_pengenaan_pajak = fields.Monetary(currency_field='currency_id', string="Dasar Pengenaan Pajak", readonly=True, store=True, compute='_get_dasar_pengenaan_pajak', track_visibility='always')
    total_nominal_diterima = fields.Monetary(currency_field='currency_id', string="Total Nominal yang Diterima", readonly=True, store=True, compute='_get_total_nominal_diterima', track_visibility='always')

    @api.multi
    def _konfirmasi_pembayaran_count(self):
        for each in self:
            konfirmasi_pembayaran_ids = self.env['sis.invoice.konfirmasi'].sudo().search([('invoice', '=', each.id)])
            each.konfirmasi_pembayaran_count = sum(tagihan['jumlah_pembayaran'] for tagihan in konfirmasi_pembayaran_ids)
   
    @api.multi
    def konfirmasi_pembayaran_view(self):
        self.ensure_one()
        domain = [
            ('invoice', '=', self.id)]
        return {
            'name': _('Konfirmasi Pembayaran'),
            'domain': domain,
            'res_model': 'sis.invoice.konfirmasi',
            'type': 'ir.actions.act_window',
            'view_id': False,
            'view_mode': 'tree,form',
            'view_type': 'form',
            'help': _('''<p class="oe_view_nocontent_create">
                           Buatlah konfirmasi pembayaran...
                        </p>'''),
            'limit': 80,
            'context': "{'default_invoice': '%s'}" % self.id
        }

    @api.depends('kegiatan', 'bidang_uji', 'no_urut')
    def _get_nomor_invoice(self):
        for r in self:
            if not r.nomor_invoice or r.nomor_invoice != '':
                year = str(datetime.now().year)[-2:] ## get the last 2 digits only
                #month = str(datetime.now().month)
                month = datetime.now().strftime('%m')
                if r.bidang_uji.code and r.id:
                    #romawi = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII']
                    #no = str(r.id)
                    #no = no.zfill(4)
                    no = str(r.no_urut)
                    ## untuk pengecekan apakah tipe kegiatannya Refreshment atau bukan
                    ## apabila refreshment, bidang_uji akan bernilai REF, sebaliknya akan bernilai sesuai kode bidang uji
                    if r.kegiatan.tipe_kegiatan == 'register':
                        bidang_uji = str(r.bidang_uji.code)
                    else:
                        bidang_uji = 'SUR'
                    #r.nomor_invoice = no + '/LSPP/KEU-' + bidang_uji + '/' + romawi[int(month)-1] + '/' + year
                    
                    #Format baru per 2019 untuk penomoran Invoice menjadi contoh: 0001INV-LSPP/MR1219
                    #Format baru per 2024, menjadi 'INV/LSP-LSPP/'
                    r.nomor_invoice = no + 'INV/LSP-LSPP/' + bidang_uji + month + year

    @api.depends('nomor_invoice')
    def _get_name(self):
        for r in self:
            if r.nomor_invoice:
                r.name = r.nomor_invoice

    @api.depends('tanggal_tagihan')
    def _get_ast_tgl_tagihan(self):
        for r in self:
            if r.tanggal_tagihan:
                tgl_tagihan = datetime.strptime(r.tanggal_tagihan, DEFAULT_SERVER_DATETIME_FORMAT) + timedelta(hours=7)
                r.ast_tanggal_tagihan = tgl_tagihan.strftime("%Y/%m/%d")

    @api.depends('tanggal_jatuh_tempo')
    def _get_ast_tgl_jatuh_tempo(self):
        for r in self:
            if r.tanggal_jatuh_tempo:
                tgl_jatuh_tempo = datetime.strptime(r.tanggal_jatuh_tempo, DEFAULT_SERVER_DATETIME_FORMAT) + timedelta(hours=7)
                r.ast_tanggal_jatuh_tempo = tgl_jatuh_tempo.strftime("%Y/%m/%d")             

    @api.depends('kegiatan')
    def _get_kota(self):
        for r in self:
            if r.kegiatan:
                r.kota = r.kegiatan.kota.id

    @api.depends('kegiatan')
    def _get_tuk(self):
        for r in self:
            if r.kegiatan:
                r.tuk = r.kegiatan.tuk.id

    @api.depends('kegiatan')
    def _get_tanggal_uji(self):
        for r in self:
            if r.kegiatan:
                r.tanggal_uji = r.kegiatan.tanggal_uji

    @api.depends('institusi', 'total_sebelum_pajak')
    def _get_tax(self):
        for r in self:
            r.persen_pajak = self._get_default_tax() # default value
            if r.institusi and r.institusi.skema_pajak:
                if r.institusi.skema_pajak.detail:
                    pajaks = r.institusi.skema_pajak.detail
                    for pajak in pajaks:
                        if pajak.active == True and pajak.code == 'ppn':
                            r.persen_pajak = pajak.value

    @api.depends('total_sebelum_pajak', 'diskon', 'biaya_admin', 'persen_pajak')
    def _get_total_pajak(self):
        for r in self:
            if r.total_sebelum_pajak and r.persen_pajak:
                r.total_pajak = math.ceil((r.total_sebelum_pajak - r.diskon + r.biaya_admin) * r.persen_pajak / 100)
            else:
                r.total_pajak = 0

    @api.depends('total_sebelum_pajak', 'total_pajak', 'diskon', 'biaya_admin')
    def _get_total_setelah_pajak(self):
        for r in self:
            if r.total_sebelum_pajak:
                r.total_setelah_pajak = math.ceil((r.total_sebelum_pajak - r.diskon + r.biaya_admin) + r.total_pajak)

    @api.depends('total_setelah_pajak')
    def _get_terbilang(self):
        for r in self:
            if r.total_sebelum_pajak:
                r.terbilang = self._generate_terbilang(int(r.total_setelah_pajak)) + ' Rupiah'

    @api.depends('sesi')
    def _get_waktu_uji(self):
        for r in self:
            if r.sesi:
                r.waktu_uji = str(r.sesi.waktu_uji_mulai) + ' - ' + str(r.sesi.waktu_uji_akhir)

    @api.depends('total_sebelum_pajak', 'diskon', 'biaya_admin')
    def _get_pph(self):
        for r in self:
            persen_pph = 0
            if r.institusi and r.institusi.skema_pajak:
                if r.institusi.skema_pajak.detail:
                    pajaks = r.institusi.skema_pajak.detail
                    for pajak in pajaks:
                        if pajak.active == True and pajak.code == 'pph':
                            persen_pph = pajak.value
            if r.total_sebelum_pajak:
                r.pph = (r.total_sebelum_pajak - r.diskon + r.biaya_admin) * persen_pph / 100
            else:
                r.pph = 0

    @api.depends('peserta_invoices')
    def _get_jumlah_peserta(self):
        for r in self:
            r.jumlah_peserta = len(r.peserta_invoices)

    @api.depends('dasar_pengenaan_pajak')
    def _get_pph(self):
        for r in self:
            persen_pph = 0
            if r.institusi and r.institusi.skema_pajak:
                if r.institusi.skema_pajak.detail:
                    pajaks = r.institusi.skema_pajak.detail
                    for pajak in pajaks:
                        if pajak.active == True and pajak.code == 'pph':
                            persen_pph = pajak.value
            if r.dasar_pengenaan_pajak:
                r.pph = r.dasar_pengenaan_pajak * persen_pph / 100
            else:
                r.pph = 0

    @api.depends('total_setelah_pajak', 'pph')
    def _get_total_nominal_diterima(self):
        for r in self:
            r.total_nominal_diterima = math.ceil((r.total_setelah_pajak or 0) - (r.pph or 0))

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
            return {'domain': {'sesi': [('kegiatan', '=', self.kegiatan.id)], 'institusi': [('id', 'in', list(set(institusi)))], 'bidang_uji': [('id', 'in', list(set(bidang_uji)))], 'skema_sertifikasi': [('id', 'in', list(set(skema_uji)))]}}
        else:
            return {'domain': {'sesi': [], 'institusi': [], 'bidang_uji': [], 'skema_sertifikasi': []}}

    @api.onchange('institusi')
    def _onchange_institusi(self):
        if self.institusi:
            return {'domain': {'pic': [('institusi', '=', self.institusi.id)],'skema_pajak': [('id', '=', self.institusi.skema_pajak.id)]}}
        else:
            return {'domain': {'pic': [], 'skema_pajak': []}}

    @api.onchange('kegiatan', 'tipe_pembayaran', 'institusi')
    def _onchange_kegiatan_institusi(self):
        if self.kegiatan and self.tipe_pembayaran and self.institusi:
            invoices = self.env['sis.invoice'].search([('kegiatan', '=', self.kegiatan.id), ('tipe_pembayaran', '=', self.tipe_pembayaran), ('institusi', '=', self.institusi.id)])
            if invoices:
                for invoice in invoices:
                    no_invoice = invoice.nomor_invoice
                message = 'Invoice untuk perusahaan '+self.institusi.name+' pada kegiatan '+self.kegiatan.name+' sudah ada dengan nomor: '+no_invoice
                return {
                    'warning': {'title': _('Error'), 'message': _(message), },
                }
                #raise ValidationError(_('Sorry, pal, try again'))

    def _check_tanggal_jatuh_tempo(self):
        for r in self:
            if r.tanggal_tagihan and r.tanggal_jatuh_tempo:
                if r.tanggal_jatuh_tempo < r.tanggal_tagihan:
                    return False
        return True

    _constraints = [(_check_tanggal_jatuh_tempo, ('Tanggal Jatuh Tempo harus lebih besar dari tanggal tagihan!'), ['tanggal_jatuh_tempo'])]

    @api.multi
    def action_open(self):
        self.write({'state': 'open'})

    @api.multi
    def action_paid(self):
        self.write({'state': 'paid'})

        data = {
            "current_date": self._mapping_local_month(date.today().strftime('%d %B %Y'))
        }

        pdf = self.env['report'].sudo().get_pdf([self.id], 'sis_invoice.laporan_invoice', data=data)
        attachment = {
            'name': 'invoice_attachment',
            'datas': base64.encodestring(pdf),
            'datas_fname': 'INV_' + self.nomor_invoice + '.pdf',
            'res_model': 'sis.invoice',
            'res_id': self.id,
            'mimetype': 'application/x-pdf'
        }
        attach = self.env['ir.attachment'].create(attachment)
        template = self.env.ref('sis_invoice.email_invoice_template')
        template.attachment_ids = [(4, attach.id)]  # link attachment
        email = self.env['mail.template'].browse(template.id)
        if email.send_mail(self.id, force_send=True):
            self.qty_invoice_sent = self.qty_invoice_sent + 1
            self.invoice_sent_date = str(datetime.now().strftime("%d-%m-%Y %H:%M:%S")) + ' WIB'
            self.invoice_sent_to = self.pic.email
            template.attachment_ids = [(3, attach.id)]  # unlink attachment

    @api.multi
    def action_cancelled(self):
        self.write({'state': 'cancelled'})

    @api.multi
    def print_invoice(self):
        return self.env['report'].get_action(self, 'sis_invoice.laporan_invoice')

    @api.multi
    def action_send_invoice(self):
        self.write({'state': 'open'})

        data = {
            "current_date": self._mapping_local_month(date.today().strftime('%d %B %Y'))
        }

        pdf = self.env['report'].sudo().get_pdf([self.id], 'sis_invoice.laporan_invoice', data=data)
        attachment = {
            'name': 'invoice_attachment',
            'datas': base64.encodestring(pdf),
            'datas_fname': 'INV_' + self.nomor_invoice + '.pdf',
            'res_model': 'sis.invoice',
            'res_id': self.id,
            'mimetype': 'application/x-pdf'
        }
        attach = self.env['ir.attachment'].create(attachment)
        template = self.env.ref('sis_invoice.email_invoice_template')
        template.attachment_ids = [(4, attach.id)]  # link attachment
        email = self.env['mail.template'].browse(template.id)
        email.send_mail(self.id, force_send=True)
        #template.attachment_ids = [(3, attach.id)]  # unlink attachment
        if email.send_mail(self.id, force_send=True):
            self.qty_invoice_sent = self.qty_invoice_sent + 1
            self.invoice_sent_date = str(datetime.now().strftime("%d-%m-%Y %H:%M:%S")) + ' WIB'
            self.invoice_sent_to = self.pic.email
            template.attachment_ids = [(3, attach.id)]  # unlink attachment

    @api.model
    def create(self, vals):
        inv = super(Invoice, self).create(vals)

        #inv['no_urut'] = self.env['ir.sequence'].next_by_code('sis.invoice.no_seq')
        no_urut = 1
        year = str(datetime.now().year)
        
        #untuk membedakan apakah kegiatan Uji Kompetensi/Refreshment, sehingga REF tidak lagi diambil sebagai Bidang Uji
        if inv.kegiatan.tipe_kegiatan == 'register':
            code = inv.bidang_uji.code
        else:
            code = 'REF'
        sequences = self.env['sis.invoice.sequence'].search([('name', '=', code), ('tahun', '=', year)])
        if sequences:
            for sequence in sequences:
                no_urut = sequence.no_urut + 1
                sequence.write({'no_urut': no_urut})
        else:
            self.env['sis.invoice.sequence'].create({'name': code, 'tahun': year, 'no_urut': 1})

        #no_urut = str(no_urut)
        no_urut = str(no_urut).zfill(4)
        inv['no_urut'] = no_urut

        # ketika create tagihan perusahaan, otomatis tambah rincian invoice dan rincian peserta
        if inv.institusi and inv.tipe_pembayaran == 'perusahaan':

            # set skema temp
            skema_temp = {}
            skema_temps = self.env['sis.kegiatan.skema_sertifikasi'].search([('kegiatan', '=', inv.kegiatan.id), ('skema_sertifikasi.bidang_uji', '=', inv.bidang_uji.id)])
            for temp in skema_temps:
                skema_temp[temp.skema_sertifikasi.id] = 0

            # tambah rincian peserta
            if inv.ditagihkan_berdasarkan == 'skema': #apabila ditagihkan per Skema (Level)
                pesertas = self.env['sis.kegiatan.peserta'].search([('kegiatan', '=', inv.kegiatan.id),('registered_by', '=', inv.institusi.name),('skema_sertifikasi.skema_sertifikasi', '=', inv.skema_sertifikasi.id)])
            elif inv.ditagihkan_berdasarkan == 'bidang': #apabila ditagihkan per Bidang
                pesertas = self.env['sis.kegiatan.peserta'].search([('kegiatan', '=', inv.kegiatan.id),('registered_by', '=', inv.institusi.name),('skema_sertifikasi.bidang_uji', '=', inv.bidang_uji.id)])

            for peserta in pesertas:
                skema_temp[peserta.skema_sertifikasi.skema_sertifikasi.id] = 1
                exist_peserta_invoice = False
                check_invoices = self.env['sis.invoice'].search([('kegiatan', '=', inv.kegiatan.id), ('tipe_pembayaran', '=', 'pribadi'), ('state', 'in', ('open', 'paid'))])
                for check_invoice in check_invoices:
                    check_peserta_invoices = self.env['sis.invoice.peserta'].search([('invoice', '=', check_invoice.id), ('peserta', '=', peserta.peserta.id)])
                    for check_peserta_invoice in check_peserta_invoices:
                        if check_peserta_invoice:
                            exist_peserta_invoice = True

                if exist_peserta_invoice == False and (peserta.state == 'attend' or peserta.state == 'cancelled'):
                    self.env['sis.invoice.peserta'].create({'invoice': inv.id, 'peserta': peserta.peserta.id, 'skema_sertifikasi': peserta.skema_sertifikasi.skema_sertifikasi.id})

            # tambah rincian invoice
            subtotal = 0
            if inv.ditagihkan_berdasarkan == 'skema': #apabila ditagihkan per Skema (Level)
                skemas = self.env['sis.kegiatan.skema_sertifikasi'].search([('kegiatan', '=', inv.kegiatan.id), ('skema_sertifikasi', '=', inv.skema_sertifikasi.id)])
            elif inv.ditagihkan_berdasarkan == 'bidang': #apabila ditagihkan per Bidang
                skemas = self.env['sis.kegiatan.skema_sertifikasi'].search([('kegiatan', '=', inv.kegiatan.id), ('skema_sertifikasi.bidang_uji', '=', inv.bidang_uji.id)])
            for skema in skemas:
                if skema_temp[skema.skema_sertifikasi.id] == 1:
                    jumlah_pesanan = 0
                    for peserta in skema.skema_sertifikasi_pesertas:
                        if peserta.registered_by.id == inv.institusi.id:
                            jumlah_pesanan = jumlah_pesanan + 1
                    # jumlah_pesanan = len(skema.skema_sertifikasi_pesertas)
                    if jumlah_pesanan > 0:
                        biaya_uji = 0
                        biayas = self.env['sis.md.biaya_uji'].search([('metode_uji', '=', skema.metode_uji.id), ('id_schema', '=', skema.skema_sertifikasi.id)])
                        for biaya in biayas:
                            biaya_uji = biaya.price
                        subtotal = subtotal + (biaya_uji * jumlah_pesanan)
                        self.env['sis.invoice.rincian'].create({'skema_sertifikasi': skema.skema_sertifikasi.id, 'jumlah_pesanan': jumlah_pesanan, 'harga_satuan': biaya_uji, 'invoice': inv.id, 'keterangan': skema.metode_uji.name})

            # get tax
            persen_pph = 0
            persen_pajak = self._get_default_tax()  # default value
            if inv.institusi.skema_pajak:
                if inv.institusi.skema_pajak.detail:
                    pajaks = inv.institusi.skema_pajak.detail
                    for pajak in pajaks:
                        if pajak.active == True and pajak.code == 'ppn':
                            persen_pajak = pajak.value
                        if pajak.active == True and pajak.code == 'pph':
                            persen_pph = pajak.value

            dasar_pengenaan_pajak = subtotal - (inv.diskon or 0)
            total_pajak = dasar_pengenaan_pajak * persen_pajak / 100
            pph = dasar_pengenaan_pajak * persen_pph / 100
            total_setelah_pajak = dasar_pengenaan_pajak + (inv.biaya_admin or 0) + total_pajak
            total_nominal_diterima = total_setelah_pajak - pph

            # update total order and tax
            inv['total_sebelum_pajak'] = math.ceil(subtotal)
            inv['dasar_pengenaan_pajak'] = math.ceil(dasar_pengenaan_pajak)
            inv['total_pajak'] = math.ceil(total_pajak)
            inv['pph'] = pph
            inv['total_setelah_pajak'] = math.ceil(total_setelah_pajak)
            inv['total_nominal_diterima'] = math.ceil(total_nominal_diterima)

        # update config for invoice limit
        conf = self.env['sis.invoice.config'].search([('id', '>', 0)])
        for c in conf:
            inv['name1'] = c.name1
            inv['name2'] = c.name2
            inv['role1'] = c.role1
            inv['role2'] = c.role2
            inv['limit1'] = c.limit1

        return inv

    @api.multi
    def write(self, vals):
        inv = super(Invoice, self).write(vals)

        # update invoice total apabila rincian order di update
        invoice_id = self.id
        biaya_per_batch = self.biaya_per_batch
        total = 0
        rincian_invoices = self.env['sis.invoice.rincian'].search([('invoice', '=', invoice_id)])
        for rincian in rincian_invoices:
            if rincian.biaya_per_batch == True:
                subtotal = rincian.harga_satuan
                if not self.biaya_per_batch or self.biaya_per_batch == False:
                    biaya_per_batch = True
            else:
                subtotal = rincian.harga_satuan * rincian.jumlah_pesanan
                biaya_per_batch = False
            total = total + subtotal

        if 'stop_write_recursion' not in self.env.context:
            # get tax
            persen_pph = 0
            persen_pajak = self._get_default_tax()  # default value
            if self.institusi.skema_pajak:
                if self.institusi.skema_pajak.detail:
                    pajaks = self.institusi.skema_pajak.detail
                    for pajak in pajaks:
                        if pajak.active == True and pajak.code == 'ppn':
                            persen_pajak = pajak.value
                        if pajak.active == True and pajak.code == 'pph':
                            persen_pph = pajak.value

            if total > 0:
                total_sebelum_pajak = total
                dasar_pengenaan_pajak = total_sebelum_pajak - (self.diskon or 0)
                total_pajak = dasar_pengenaan_pajak * persen_pajak / 100
                pph = dasar_pengenaan_pajak * persen_pph / 100
                total_setelah_pajak = dasar_pengenaan_pajak + (self.biaya_admin or 0) + total_pajak
                total_nominal_diterima = total_setelah_pajak - pph

                self.with_context(stop_write_recursion=1).write({
                    'total_sebelum_pajak': math.ceil(total_sebelum_pajak),
                    'dasar_pengenaan_pajak': math.ceil(dasar_pengenaan_pajak),
                    'total_pajak': math.ceil(total_pajak),
                    'pph': pph,
                    'total_setelah_pajak': math.ceil(total_setelah_pajak),
                    'total_nominal_diterima': math.ceil(total_nominal_diterima),
                    'biaya_per_batch': biaya_per_batch
                })

        return inv

class RincianInvoice(models.Model):
    _name = 'sis.invoice.rincian'
    _inherit = 'mail.thread'
    _description = 'Rincian Tagihan'

    def _get_default_currency_id(self):
        return self.env.user.company_id.currency_id.id

    def _get_default_tax(self):
        tax = self.env['sis.invoice.pajak'].search([('active', '=', True)])
        if tax is not None:
            persen_pajak = tax[0].persen_pajak
        else:
            persen_pajak = 0
        return persen_pajak

    skema_sertifikasi = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", track_visibility='onchange', required=True, domain="[('active','=',True)]")
    jumlah_pesanan = fields.Integer(string="Jumlah Pesanan", track_visibility='onchange', required=True)
    biaya_per_batch = fields.Boolean(string='Biaya per Batch?', default=False, required=True, help="Buat menjadi True apabila biaya yang akan dimasukkan adalah biaya per batch")
    keterangan = fields.Text(string="Keterangan", track_visibility='onchange')
    #persen_pajak = fields.Float(string="Persen Pajak", default=_get_default_tax, readonly=True, track_visibility='onchange')
    persen_pajak = fields.Float(string="Persen Pajak", compute='_get_tax', readonly=True, store=True, track_visibility='onchange')
    currency_id = fields.Many2one('res.currency', 'Mata Uang', default=_get_default_currency_id, required=True)
    harga_satuan = fields.Monetary(currency_field='currency_id', string="Harga Satuan", track_visibility='always', required=True)
    subtotal = fields.Monetary(currency_field='currency_id', string="Subtotal", readonly=True, store=True, compute='_get_subtotal', track_visibility='always')
    pajak = fields.Monetary(currency_field='currency_id', string="Pajak", readonly=True, store=True, compute='_get_pajak', track_visibility='always')
    invoice = fields.Many2one('sis.invoice', ondelete='restrict', string="Invoice", track_visibility='onchange', required=True)

    @api.depends('harga_satuan', 'jumlah_pesanan')
    def _get_subtotal(self):
        for r in self:
            if r.harga_satuan and r.jumlah_pesanan:
                if r.biaya_per_batch == False:
                    r.subtotal = r.harga_satuan * r.jumlah_pesanan
                else:
                    r.subtotal = r.harga_satuan

    @api.depends('invoice')
    def _get_tax(self):
        for r in self:
            r.persen_pajak = self._get_default_tax()  # default value
            if r.invoice.institusi and r.invoice.institusi.skema_pajak:
                if r.invoice.institusi.skema_pajak.detail:
                    pajaks = r.invoice.institusi.skema_pajak.detail
                    for pajak in pajaks:
                        if pajak.active == True and pajak.code == 'ppn':
                            r.persen_pajak = pajak.value

    @api.depends('harga_satuan', 'jumlah_pesanan', 'persen_pajak')
    def _get_pajak(self):
        for r in self:
            if r.harga_satuan and r.jumlah_pesanan and r.persen_pajak:
                r.pajak = (r.harga_satuan * r.jumlah_pesanan) * r.persen_pajak / 100


class RincianPeserta(models.Model):
    _name = 'sis.invoice.peserta'
    _inherit = 'mail.thread'
    _description = 'Rincian Peserta'

    def _get_default_currency_id(self):
        return self.env.user.company_id.currency_id.id    

    peserta = fields.Many2one('sis.kontak.partner', string="Peserta", ondelete='restrict', track_visibility='onchange', required=True, domain="[('category','=','asesi')]")
    skema_sertifikasi = fields.Many2one('sis.md.skema_sertifikasi', readonly=False, string="Skema Sertifikasi", compute='_get_skema_sertifikasi', ondelete='restrict', track_visibility='onchange')
    biaya = fields.Monetary(currency_field='currency_id', readonly=False, string="Biaya", compute='_get_biaya', track_visibility='onchange')
    currency_id = fields.Many2one('res.currency', 'Mata Uang', default=_get_default_currency_id, required=True)
    nama = fields.Char(string="Nama Lengkap", readonly=True, store=True, compute='_get_name', track_visibility='onchange')
    nik = fields.Char(string="NIK", readonly=True, store=True, compute='_get_nik', track_visibility='onchange')
    nia = fields.Char(string="NIA", readonly=True, store=True, compute='_get_nia', track_visibility='onchange')
    jabatan = fields.Char(string="Jabatan", readonly=True, store=True, compute='_get_jabatan', track_visibility='onchange')
    lokasi_uji = fields.Char(string="Lokasi Uji", readonly=True, store=True, compute='_get_lokasi_uji', track_visibility='onchange')
    tanggal_uji = fields.Date(string="Tanggal Uji", readonly=True, store=True, compute='_get_tanggal_uji', track_visibility='onchange')
    invoice = fields.Many2one('sis.invoice', ondelete='restrict', string="Invoice", track_visibility='onchange', required=True)

    @api.depends('peserta')
    def _get_name(self):
        for r in self:
            if r.peserta:
                r.nama = r.peserta.name

    @api.depends('peserta')
    def _get_nik(self):
        for r in self:
            if r.peserta:
                r.nik = r.peserta.nik

    @api.depends('peserta')
    def _get_nia(self):
        for r in self:
            if r.peserta:
                r.nia = r.peserta.nia

    @api.depends('peserta')
    def _get_jabatan(self):
        for r in self:
            if r.peserta:
                if r.peserta.pekerjaan:
                    for s in r.peserta.pekerjaan:
                        if s.jabatan:
                            r.jabatan = s.jabatan

    @api.depends('invoice')
    def _get_lokasi_uji(self):
        for r in self:
            if r.invoice:
                r.lokasi_uji = r.invoice.kegiatan.tuk.name

    @api.depends('invoice')
    def _get_tanggal_uji(self):
        for r in self:
            if r.invoice:
                r.tanggal_uji = r.invoice.kegiatan.tanggal_uji

    @api.depends('invoice')
    def _get_skema_sertifikasi(self):
        for r in self:
            if r.invoice:
                if r.invoice.sesi:
                    skema_sertifikasis = self.env['sis.kegiatan.peserta'].search([('kegiatan', '=', r.invoice.kegiatan.id), ('peserta', '=', r.peserta.id), ('sesi', '=', r.invoice.sesi.id)])
                else:
                    skema_sertifikasis = self.env['sis.kegiatan.peserta'].search([('kegiatan', '=', r.invoice.kegiatan.id), ('peserta', '=', r.peserta.id)])
                for level in skema_sertifikasis:
                    r.skema_sertifikasi = level.skema_sertifikasi.skema_sertifikasi

    @api.depends('invoice', 'skema_sertifikasi')
    def _get_biaya(self):
        for r in self:
            if r.invoice:
                biayas = self.env['sis.invoice.rincian'].search([('invoice', '=', r.invoice.id), ('skema_sertifikasi', '=', r.skema_sertifikasi.id)])
                for biaya in biayas:
                    r.biaya = biaya.harga_satuan

class PembayaranInvoice(models.Model):
    _name = 'sis.invoice.pembayaran'
    _inherit = 'mail.thread'
    _rec_name = 'keterangan'
    _description = 'Pembayaran Tagihan'

    def _get_default_currency_id(self):
        return self.env.user.company_id.currency_id.id

    currency_id = fields.Many2one('res.currency', 'Mata Uang', default=_get_default_currency_id, required=True)
    total_pembayaran = fields.Monetary(currency_field='currency_id', string="Total Pembayaran", track_visibility='always')
    tanggal_pembayaran = fields.Datetime(string="Tanggal Pembayaran", track_visibility='onchange', required=True)
    keterangan = fields.Text(string="Keterangan", track_visibility='onchange')
    metode_pembayaran = fields.Char(string="Metode Pembayaran", track_visibility='onchange')
    status = fields.Selection([('success', 'Sukses'), ('pending', 'Pending'), ('fail', 'Gagal')], string="Status Pembayaran", track_visibility='onchange', required=True, default='success')
    invoice = fields.Many2one('sis.invoice', ondelete='restrict', string="Invoice", track_visibility='onchange', required=True)
    transaction_id = fields.Char(string="Transaction ID", track_visibility='onchange')
    status_midtrans = fields.Char(string="Status Midtrans", track_visibility='onchange')
    cc = fields.Char(string="Credit Card", track_visibility='onchange')
    acquiring_bank = fields.Char(string="Acquiring Bank", track_visibility='onchange')
    bank_response = fields.Char(string="Bank Response", track_visibility='onchange')
    approval_code = fields.Char(string="Approval Code", track_visibility='onchange')
    link_midtrans = fields.Char(string="Link Midtrans", track_visibility='onchange')

class PajakInvoice(models.Model):
    _name = 'sis.invoice.pajak'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Pajak Tagihan'

    name = fields.Char(string="Nama", track_visibility='onchange', required=True)
    persen_pajak = fields.Integer(string="Persen Pajak (%)", track_visibility='onchange', required=True)
    active = fields.Boolean(string='Active', default=True, track_visibility='onchange')

class KonfirmasiPembayaran(models.Model):
    _name = 'sis.invoice.konfirmasi'
    _inherit = 'mail.thread'
    _rec_name = 'invoice'
    _description = 'Konfirmasi Pembayaran'
    
    def _get_default_currency_id(self):
        return self.env.user.company_id.currency_id.id

    currency_id = fields.Many2one('res.currency', 'Mata Uang', default=_get_default_currency_id, required=True)
    invoice = fields.Many2one('sis.invoice', ondelete='restrict', string="Invoice", track_visibility='onchange', required=True, domain="['|', ('state','=','open'), ('state','=','paid')]")
    invoice_id = fields.Text(string="Invoice ID", readonly=True, store=True, compute='_get_invoice_id', track_visibility='onchange')
    tanggal_pembayaran = fields.Datetime(string="Tanggal Pembayaran", track_visibility='onchange', required=True)
    nama_bank = fields.Char(string="Nama Bank Pengirim", track_visibility='onchange')
    cabang_bank = fields.Char(string="Cabang Bank Pengirim", track_visibility='onchange')
    nama_pemilik_bank = fields.Char(string="Nama Pemilik Akun Pengirim", track_visibility='onchange')
    norek_bank = fields.Char(string="No. Rekening Bank Pengirim", track_visibility='onchange')
    bukti_pembayaran = fields.Char(string="Bukti Pembayaran", track_visibility='onchange')
    no_referensi = fields.Char(string="No. Referensi", track_visibility='onchange')
    jumlah_pembayaran = fields.Monetary(currency_field='currency_id', string="Jumlah Pembayaran", store=True, track_visibility='onchange')
    nama_bank_tujuan = fields.Char(string="Nama Bank Penerima", track_visibility='onchange')
    cabang_bank_tujuan = fields.Char(string="Cabang Bank Penerima", track_visibility='onchange')
    nama_pemilik_bank_tujuan = fields.Char(string="Nama Pemilik Akun Penerima", track_visibility='onchange')
    norek_bank_tujuan = fields.Char(string="No. Rekening Bank Penerima", track_visibility='onchange')
    state = fields.Selection([('uploaded', 'Diunggah'), ('accepted', 'Diterima'), ('cancelled', 'Batal')], string="Status Konfirmasi", track_visibility='onchange', required=True, default='uploaded')
    pic = fields.Many2one('sis.kontak.pic_institusi', string="PIC", track_visibility='onchange')
    peserta = fields.Many2one('sis.kontak.partner', string="Peserta", track_visibility='onchange', domain=[('category', '=', 'asesi')])

    is_pph = fields.Boolean(string='Potong PPh?', default=False, track_visibility='onchange')
    jumlah_pph = fields.Monetary(currency_field='currency_id', string="Jumlah Potongan PPh", store=True, track_visibility='onchange')
    bukti_potong = fields.Char(string="Bukti Potong Pajak", track_visibility='onchange')
    
    # Field tipe_transaksi,status_institusi,status_pph,nomor_invoice,status_invoice,ast_tanggal_pembayaran untuk keperluan AST
    tipe_transaksi = fields.Char(string="Tipe Transaksi", default='PY', required=True)
    status_institusi = fields.Integer(string="Status Institusi", compute='_get_status_institusi')
    status_pph = fields.Integer(string="Status PPh (yes/no)", compute='_get_status_pph')
    nomor_invoice = fields.Char(string="Nomor Invoice", compute='_get_nomor_invoice')
    status_invoice = fields.Integer(string="Status Pembayaran", compute='_get_status_invoice')
    ast_tanggal_pembayaran = fields.Char(string="AST Tanggal Pembayaran", compute='_get_ast_tgl_pembayaran', store=True)

    @api.depends('invoice')
    def _get_invoice_id(self):
        for r in self:
            if r.invoice:
                r.invoice_id = r.invoice.id
    
    @api.depends('invoice')
    def _get_nomor_invoice(self):
        for r in self:
            if r.invoice:
                r.nomor_invoice = r.invoice.nomor_invoice

    @api.depends('invoice')
    def _get_status_institusi(self):
        for r in self:
            if r.invoice.tipe_pembayaran == 'perusahaan':
                r.status_institusi = 2
            elif r.invoice.tipe_pembayaran == 'pribadi':
                r.status_institusi = 1
    
    @api.depends('invoice')
    def _get_status_pph(self):
        for r in self:
            if r.invoice.pph:
                r.status_pph = 1
            elif not r.invoice.pph:
                r.status_pph = 0

    @api.depends('invoice')
    def _get_status_invoice(self):
        for r in self:
            if r.invoice.state == 'paid':
                r.status_invoice = 1
            elif r.invoice.state != 'paid':
                r.status_invoice = 0 
                
    @api.depends('tanggal_pembayaran')
    def _get_ast_tgl_pembayaran(self):
        for r in self:
            if r.tanggal_pembayaran:
                tgl_pembayaran = datetime.strptime(r.tanggal_pembayaran, DEFAULT_SERVER_DATETIME_FORMAT) + timedelta(hours=7)
                r.ast_tanggal_pembayaran = tgl_pembayaran.strftime("%Y/%m/%d")  

    @api.multi
    def action_accepted(self):
        local_context = self.env.context.copy()

        if self.invoice.tipe_pembayaran == 'pribadi':
            send_to = self.invoice.customer.email
        else:
            send_to = self.invoice.pic.email

        invoice = self.env['sis.invoice']
        current_time = invoice._mapping_local_month(date.today().strftime('%d %B %Y'))

        local_context.update({
            'send_to': send_to,
            'no_invoice': self.invoice.nomor_invoice,
            'institusi': self.invoice.institusi.name,
            'tipe_pembayaran': self.invoice.tipe_pembayaran,
            'customer_name': self.invoice.customer.name,
            'street_invoice': self.invoice.pic.street_invoice,
            'street2_invoice': self.invoice.pic.street2_invoice,
            'city_invoice': self.invoice.pic.city_invoice.name,
            'state_invoice': self.invoice.pic.state_invoice.name,
            'zip_invoice': self.invoice.pic.zip_invoice,
            'country_invoice': self.invoice.pic.country_invoice.name,
            #'current_time': datetime.strptime(str(datetime.now()), DEFAULT_SERVER_DATETIME_FORMAT) + timedelta(hours=7),
            'current_time': current_time,
            'tipe_kegiatan': self.invoice.kegiatan.tipe_kegiatan,
            'bidang_uji': self.invoice.bidang_uji.name,
            'tanggal_uji': self.invoice.kegiatan.tanggal_uji,
            'total_orang': len(self.invoice.rincian_invoices),
            'total_setelah_pajak': self.invoice.total_setelah_pajak,
            'terbilang': self.invoice.terbilang,
            'tanggal_pembayaran': self.tanggal_pembayaran,
            'pic_name': self.invoice.pic.name,
            'nama_pemilik_bank_tujuan': self.nama_pemilik_bank_tujuan,
            'nama_bank_tujuan': self.nama_bank_tujuan,
            'cabang_bank_tujuan': self.cabang_bank_tujuan,
            'norek_bank_tujuan': self.norek_bank_tujuan
        })
        # for email template - end

        pdf = self.env['report'].sudo().get_pdf([self.id], 'sis_invoice.laporan_konfirmasi_pembayaran')
        attachment = {
            'name': 'konfirmasi_pembayaran_attachment',
            'datas': base64.encodestring(pdf),
            'datas_fname': 'INV_' + self.invoice.nomor_invoice + '.pdf',
            'res_model': 'sis.invoice.konfirmasi',
            'res_id': self.id,
            'mimetype': 'application/x-pdf'
        }
        attach = self.env['ir.attachment'].create(attachment)
        template = self.env.ref('sis_invoice.email_konfirmasi_pembayaran')
        template.attachment_ids = [(4, attach.id)]  # link attachment
        template.with_context(local_context).send_mail(self.invoice.id, force_send=True)
        template.attachment_ids = [(3, attach.id)]  # unlink attachment
        self.write({'state': 'accepted'})

    @api.multi
    def action_cancelled(self):
        self.write({'state': 'cancelled'})

class SkemaPajakInvoice(models.Model):
    _name = 'sis.invoice.skema_pajak'
    _inherit = 'mail.thread'
    _rec_name = 'code'
    _description = 'Skema Pajak'

    code = fields.Char(string="Kode Skema Pajak", track_visibility='onchange', required=True)
    name = fields.Char(string="Nama Skema Pajak", track_visibility='onchange', required=True)
    active = fields.Boolean(string='Active', default=True, track_visibility='onchange')

    detail = fields.One2many('sis.invoice.skema_pajak_detail', 'skema_pajak', string="Detail Pajak", track_visibility='onchange')

class SkemaPajakDetailInvoice(models.Model):
    _name = 'sis.invoice.skema_pajak_detail'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Detail Skema Pajak'

    code = fields.Selection([
        ('ppn', 'PPn'),
        ('pph', 'PPh')], string="Kode Skema Pajak", track_visibility='onchange', required=True)
    name = fields.Char(string="Nama Skema Pajak", track_visibility='onchange', required=True)
    value = fields.Integer(string="Persen Pajak (%)", help="contoh: 10%", track_visibility='onchange', required=True)
    active = fields.Boolean(string='Active', default=True, track_visibility='onchange')

    skema_pajak = fields.Many2one('sis.invoice.skema_pajak', string="Skema Pajak", track_visibility='onchange')

class SequenceInvoice(models.Model):
    _name = 'sis.invoice.sequence'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Sequence Invoice'

    name = fields.Char(string="Bidang Uji", track_visibility='onchange', required=True)
    bulan = fields.Integer(string="Bulan", default=0, track_visibility='onchange')
    tahun = fields.Char(string='Tahun', default='2018', track_visibility='onchange', required=True)
    no_urut = fields.Integer(string='No Urut', default=0, track_visibility='onchange', required=True)

class ConfigInvoice(models.Model):
    _name = 'sis.invoice.config'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Config Invoice'

    def _get_default_currency_id(self):
        return self.env.user.company_id.currency_id.id

    name = fields.Char(string="Nama", track_visibility='onchange', required=True)
    name1 = fields.Char(string="Nama 1", track_visibility='onchange', required=True)
    role1 = fields.Char(string="Role 1", track_visibility='onchange', required=True)
    name2 = fields.Char(string='Nama 2', track_visibility='onchange', required=True)
    role2 = fields.Char(string="Role 2", track_visibility='onchange', required=True)
    currency_id = fields.Many2one('res.currency', 'Mata Uang', default=_get_default_currency_id, required=True)
    limit1 = fields.Monetary(string='Limit', currency_field='currency_id', track_visibility='onchange', required=True)

    @api.model
    def create(self, vals):
        inv = super(ConfigInvoice, self).create(vals)
        conf = self.env['sis.invoice.config'].search([('id', '>', 0)])
        if len(conf) > 1:
            raise ValidationError(_("Config hanya bisa ditambahkan 1 kali. Harap ubah nilai dari config yang sudah ada"))
        else:
            # last_invoices = self.env['sis.invoice'].search([], order='id desc', limit=1000)
            # for li in last_invoices:
            #     li.write({'name1': inv.name1})
            #     li.write({'name2': inv.name2})
            #     li.write({'role1': inv.role1})
            #     li.write({'role2': inv.role2})
            #     li.write({'limit': inv.limit})
            query_update = "UPDATE sis_invoice SET " \
                           "name1 = '" + inv.name1 + "', " \
                           "name2 = '" + inv.name2 + "', " \
                           "role1 = '" + inv.role1 + "', " \
                           "role2 = '" + inv.role2 + "', " \
                           "limit1 = '" + inv.limit1 + "' " \
                           "WHERE id IN (SELECT id FROM sis_invoice ORDER BY id DESC LIMIT 1000)"
            self._cr.execute(query_update)
        return inv

    @api.multi
    def write(self, vals):
        inv = super(ConfigInvoice, self).write(vals)
        # last_invoices = self.env['sis.invoice'].search([], order='id desc', limit=1000)
        # for li in last_invoices:
        #     li.write({'name1': self.name1})
        #     li.write({'name2': self.name2})
        #     li.write({'role1': self.role1})
        #     li.write({'role2': self.role2})
        #     li.write({'limit': self.limit})
        query_update = "UPDATE sis_invoice SET " \
                       "name1 = '" + str(self.name1) + "', " \
                       "name2 = '" + str(self.name2) + "', " \
                       "role1 = '" + str(self.role1) + "', " \
                       "role2 = '" + str(self.role2) + "', " \
                       "limit1 = '" + str(self.limit1) + "' " \
                       "WHERE id IN (SELECT id FROM sis_invoice ORDER BY id DESC LIMIT 1000)"
        print(query_update)
        self._cr.execute(query_update)
        return inv


