# -*- coding: utf-8 -*-

from odoo import models, fields, api
from odoo.exceptions import ValidationError


class BiayaUji(models.Model):
    _name = 'sis.md.biaya_uji'
    _inherit = 'mail.thread'
    _rec_name = 'metode_uji'
    _description = 'Biaya Uji'

    def _get_default_currency_id(self):
        return self.env.user.company_id.currency_id.id

    @api.onchange('id_schema')
    def _get_metode_uji(self):
        metode_uji_list = []
        licenses = self.env['sis.md.license'].search([('state', '=', 'approved'),('schema','=',self.env.context.get('skema_sertifikasi'))])

        for each in licenses:
            metode_uji_list.append(each.metode_uji.id)
        if metode_uji_list:
            metode_uji_domain = [('id', 'in', metode_uji_list)]
            domain = {'metode_uji': metode_uji_domain}
            return {'domain': domain}

    def _schema(self):
        return self.env.context.get('skema_sertifikasi')
    
    price = fields.Monetary(currency_field='currency_id', string='Biaya Uji', required=True, track_visibility='always')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    metode_uji = fields.Many2one('sis.md.metode_uji', string="Metode Uji", ondelete='restrict', track_visibility='onchange')
    tujuan_asesmen = fields.Many2one('sis.md.tujuan_asesmen', string="Tujuan Asesmen", ondelete='restrict', track_visibility='onchange')
    tipe_asesi = fields.Many2one('sis.md.tipe_asesi', string="Tipe Peserta Uji", ondelete='restrict', track_visibility='onchange')
    currency_id = fields.Many2one('res.currency', 'Mata Uang', default=_get_default_currency_id, required=True)
    tipe_biaya = fields.Selection([
        ('reguler', 'Reguler'),
        ('khusus', 'Khusus')
    ], string="Tipe Biaya", required=True, default='reguler')
    state = fields.Selection([
        ('draft', 'Draf'),
        ('approved', 'Disetujui')
    ], string="Status", readonly=False, copy=False, default='draft')
    hari = fields.Many2many('sis.md.weekday', string="Hari", required=True, track_visibility='onchange')
    id_schema = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", ondelete='cascade', track_visibility='onchange', default=_schema)

    @api.multi
    def action_approved(self):
        self.write({'state': 'approved'})

class BidangUji(models.Model):
    _name = 'sis.md.bidang_uji'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Bidang Uji'
    _order = 'sequence'

    code = fields.Char(string='Kode Bidang Uji', required=True, size=35, track_visibility='onchange')
    name = fields.Char(string='Nama Bidang Uji', required=True, track_visibility='onchange')
    description = fields.Html(string='Deskripsi', track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    sequence = fields.Integer(string='Sequence', default=1)
    syariah = fields.Boolean(string='Syariah', track_visibility='onchange')
    convensional = fields.Boolean(string='Konvensional', track_visibility='onchange')


class EkstraSertifikasi(models.Model):
    _name = 'sis.md.ekstra_sertifikasi'
    _inherit = 'mail.thread'
    _description = 'Ekstra Sertifikasi'

    self_assesment_text = fields.Html(string='Penilaian Mandiri', required=True, track_visibility='onchange')
    appeal_text = fields.Html(string='Banding', required=False, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    id_schema = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", ondelete='cascade',
                                track_visibility='onchange')


class KualifikasiKkni(models.Model):
    _name = 'sis.md.kualifikasi_kkni'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Kualifikasi KKNI'

    code = fields.Char(string='Kode Kualifikasi KKNI', required=True, size=2, help="contoh: 1,2,3",
                       track_visibility='onchange')
    name = fields.Char(string='Keterangan Kualifikasi KKNI', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')


class MasaBerlakuSertifikat(models.Model):
    _name = 'sis.md.masa_berlaku_sertifikat'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Masa Berlaku Sertifikat'

    expiry = fields.Integer(string='Masa Berlaku', required=True, default=2, help="Masa berlaku sertifikat dalam tahun",
                            track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    name = fields.Char(string='Masa Berlaku Sertifikat', readonly=True, store=True,
                       compute='_get_masa_berlaku_sertifikat_name', track_visibility='onchange')

    tipe_asesi = fields.Many2one('sis.md.tipe_asesi', string="Tipe Peserta Uji", ondelete='restrict',
                                 track_visibility='onchange')

    id_schema = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", ondelete='cascade',
                                track_visibility='onchange')

    @api.constrains('expiry')
    def _get_masa_berlaku_sertifikat_name(self):
        self.name = str(self.expiry) + ' ' + "tahun"


class MetodeUji(models.Model):
    _name = 'sis.md.metode_uji'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Metode Uji'

    code = fields.Char(string='Kode Metode Uji', required=True, size=35, track_visibility='onchange')
    name = fields.Char(string='Nama Metode Uji', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')


class SkemaSertifikasi(models.Model):
    _name = 'sis.md.skema_sertifikasi'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Skema Sertifikasi'

    no_schema = fields.Char(string='Nomor Skema Sertifikasi', required=True, size=35, track_visibility='onchange')
    name = fields.Char(string='Nama Skema Sertifikasi', readonly=True, store=True,
                       compute='_get_certificate_schema_name', size=150, track_visibility='onchange')
    level = fields.Char(string='Tingkat/Level Uji', required=True, size=100, track_visibility='onchange')
    code_field = fields.Char(string='Kode Bidang Pekerjaan', required=True,
                             help="Kode Bidang Pekerjaan terkait Skema Sertifikasi ini.", track_visibility='onchange')
    priority = fields.Integer(string='Prioritas', required=True, default=1, help="Prioritas skema sertifikasi",
                              track_visibility='onchange')

    code = fields.Char(string='Kode Skema Sertifikasi', size=2, help="Untuk kepentingan AST Accounting",
                       track_visibility='onchange')
    bidang_uji = fields.Many2one('sis.md.bidang_uji', string="Bidang Uji", ondelete='restrict',
                                 track_visibility='onchange')
    kualifikasi_kkni = fields.Many2one('sis.md.kualifikasi_kkni', string="Kualifikasi KKNI", ondelete='restrict',
                                       track_visibility='onchange')

    biaya_uji = fields.One2many('sis.md.biaya_uji', 'id_schema', string="Biaya Uji", track_visibility='onchange')
    syarat_sertifikasi = fields.One2many('sis.md.syarat_sertifikasi', 'id_schema', string="Persyaratan",
                                         track_visibility='onchange')
    unit_kompetensi = fields.One2many('sis.md.unit_kompetensi', 'id_schema', string="Unit Kompetensi",
                                      track_visibility='onchange')
    masa_berlaku_sertifikat = fields.One2many('sis.md.masa_berlaku_sertifikat', 'id_schema',
                                              string="Masa Berlaku Sertifikat", track_visibility='onchange')
    ekstra_sertifikasi = fields.One2many('sis.md.ekstra_sertifikasi', 'id_schema', string="Ekstra",
                                         track_visibility='onchange')
    skema_portfolio = fields.One2many('sis.md.skema_sertifikasi.portfolio', 'id_schema', string="Portfolio",
                                      track_visibility='onchange')
    skema_assessment_interview_question = fields.One2many('sis.md.assessment_interview_question', 'id_schema', string="Pertanyaan Wawancara",
                                      track_visibility='onchange')
    #skema_surveilan_assessment = fields.One2many('sis.md.surveilan.assessment_question', 'id_schema', string="Surveilan Asesmen", track_visibility='onchange')

    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    is_fast_track = fields.Boolean(string='Fast Track?', default=False, track_visibility='onchange')
    bidang_uji_code = fields.Char(string='Bidang Uji Code', readonly=True, store=True, compute='_get_bidang_uji_code')
    mapa1 = fields.Text(string='Link MAPA 01', track_visibility='onchange')
    mapa2 = fields.Text(string='Link MAPA 02', track_visibility='onchange')
    standard_type = fields.Text(string='Jenis Standard', track_visibility='onchange')
    syariah = fields.Boolean(string='Syariah', track_visibility='onchange')
    convensional = fields.Boolean(string='Konvensional', track_visibility='onchange')

    _sql_constraints = [('name_unique', 'unique(name)', 'Skema Sertifikasi sudah ada!')]

    @api.constrains('level', 'bidang_uji')
    def _get_certificate_schema_name(self):
        for r in self:
            r.name = r.bidang_uji.name + ' - ' + r.level

    @api.depends('bidang_uji')
    def _get_bidang_uji_code(self):
        for r in self:
            r.bidang_uji_code = r.bidang_uji.code

    @api.multi
    def copy(self, default=None):
        default = dict(default or {})
        copied_count = self.search_count([('name', '=like', "Copy of {}%".format(self.name))])

        if not copied_count:
            new_name = "Copy of {}".format(self.name)
        else:
            new_name = "Copy of {} ({})".format(self.name, copied_count)

        default['name'] = new_name
        return super(SkemaSertifikasi, self).copy(default)


class PortfolioCategory(models.Model):
    _name = 'sis.md.portfolio.category'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Portfolio Category'

    name = fields.Char(string='Judul Kategori Portfolio', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')


class SkemaSertifikasiPortfolio(models.Model):
    _name = 'sis.md.skema_sertifikasi.portfolio'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Skema Sertifikasi - Portfolio Question'

    name = fields.Html(string='Pertanyaan', required=True, track_visibility='onchange')
    is_show_option = fields.Boolean(string='Tampilkan Pilihan Pertanyaan', default=False, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    id_portfolio_category = fields.Many2one('sis.md.portfolio.category', string="Kategori Portfolio",
                                            ondelete='cascade', track_visibility='onchange')
    id_schema = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", ondelete='cascade',
                                track_visibility='onchange')


class StatusPembayaran(models.Model):
    _name = 'sis.md.status_pembayaran'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Status Pembayaran'

    code = fields.Char(string='Kode Status Pembayaran', required=True, size=35, track_visibility='onchange')
    name = fields.Char(string='Status Pembayaran', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')


class SyaratSertifikasi(models.Model):
    _name = 'sis.md.syarat_sertifikasi'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Syarat Sertifikasi'

    name = fields.Char(string='Kriteria', required=True)
    tipe_kegiatan = fields.Selection([('register', 'Uji Kompetensi'), ('refreshment', 'Refreshment')],
                                     string="Tipe Kegiatan", track_visibility='onchange', required=True)
    classification = fields.Selection([('mandatory', 'Mandatory'), ('non_mandatory', 'Non-Mandatory')], required=True,
                                      track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    id_schema = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", ondelete='cascade',
                                track_visibility='onchange')
    tipe_syarat_sertifikasi = fields.Many2one('sis.md.tipe_syarat_sertifikasi', string="Tipe Persyaratan",
                                              ondelete='restrict', track_visibility='onchange')
    metode_uji = fields.Many2one('sis.md.metode_uji', string="Metode Uji", track_visibility='onchange')


class TipeAsesi(models.Model):
    _name = 'sis.md.tipe_asesi'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Tipe Peserta Uji'

    code = fields.Char(string='Kode Peserta Uji', required=True, size=15, track_visibility='onchange')
    name = fields.Char(string='Tipe Peserta Uji', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')


class TipeInstitusi(models.Model):
    _name = 'sis.md.tipe_institusi'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Tipe Institusi'

    code = fields.Char(string='Kode Tipe Institusi', required=True, track_visibility='onchange')
    name = fields.Char(string='Tipe Institusi', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')


class TipeSyaratSertifikasi(models.Model):
    _name = 'sis.md.tipe_syarat_sertifikasi'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Tipe Syarat Sertifikasi'

    code = fields.Char(string='Kode Tipe Syarat Sertifikasi', required=True, size=10, track_visibility='onchange')
    name = fields.Char(string='Tipe Syarat Sertifikasi', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')


class UnitKompetensi(models.Model):
    _name = 'sis.md.unit_kompetensi'
    _inherit = 'mail.thread'
    _rec_name = 'title'
    _description = 'Unit Kompetensi'

    code = fields.Char(string='Kode Unit Kompetensi', required=True, size=35, track_visibility='onchange')
    title = fields.Char(string='Judul Kompetensi', required=True, track_visibility='onchange')
    question = fields.Text(string='Pertanyaan', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    id_schema = fields.Many2one('sis.md.skema_sertifikasi', ondelete='cascade', string="Skema Sertifikasi", track_visibility='onchange')
    element_unit_kompetensi = fields.One2many('sis.md.element_uk', 'id_unit_kompetensi', string="Element Unit Kompetensi", track_visibility='onchange')

class ElementUnitKompetensi(models.Model):
    _name = 'sis.md.element_uk'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Element Unit Kompetensi'

    name = fields.Char(string='Nama', required=True, track_visibility='onchange')
    criteria = fields.Html(string='Kriteria', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    id_unit_kompetensi = fields.Many2one('sis.md.unit_kompetensi', ondelete='cascade', string="Unit Kompetensi", track_visibility='onchange')


class FAQ(models.Model):
    _name = 'sis.md.faq'
    _inherit = 'mail.thread'
    _rec_name = 'title'
    _description = 'Frequently Asked Question'

    title = fields.Char(string='Judul', required=True, track_visibility='onchange')
    type = fields.Selection(
        [('general', 'General'),
         ('etest', 'E-Test'),
         ('vcon', 'Video Conference'),
         ('wawancara', 'Wawancara'),
         ('tertulis', 'Tertulis')],
        track_visibility='onchange', string='Tipe FAQ')
    detail = fields.Html(string='Isi untuk FAQ', required=True, track_visibility='onchange')


class TOC(models.Model):
    _name = 'sis.md.toc'
    _inherit = 'mail.thread'
    _rec_name = 'title'
    _description = 'Terms of Condition'

    title = fields.Char(string='Judul', required=True, track_visibility='onchange')
    detail = fields.Html(string='Isi untuk TOC', required=True, track_visibility='onchange')


class InterviewReview(models.Model):
    _name = 'sis.md.interview.review'
    _inherit = 'mail.thread'
    _rec_name = 'title'
    _description = 'Interview Review Options'

    title = fields.Char(string='Nama Opsi', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')


class InterviewTuk(models.Model):
    _name = 'sis.md.interview.tuk'
    _inherit = 'mail.thread'
    _rec_name = 'title'
    _description = 'Interview TUK'

    title = fields.Char(string='Nama TUK', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')


class Ebook(models.Model):
    _name = 'sis.md.ebook'
    _inherit = 'mail.thread'
    _rec_name = 'title'
    _description = 'Ebook'

    title = fields.Char(string='Nama Ebook', required=True, track_visibility='onchange')
    price = fields.Float(string='Harga', required=True, track_visibility='onchange')
    image = fields.Binary(string='Image', required=True)
    link_url = fields.Char(string='Link Url', required=True, track_visibility='onchange')
    desc = fields.Text(string='Deskripsi', track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')


class GelarProfesi(models.Model):
    _name = 'sis.md.gelar_profesi'
    _inherit = 'mail.thread'
    _rec_name = 'title'
    _description = 'Gelar Profesi'

    title = fields.Char(string='Nama Gelar', required=True, track_visibility='onchange')
    description = fields.Text(string='Deskripsi', track_visibility='onchange')
    type = fields.Selection(
        [('specialist', 'Spesialis'),
         ('generalist', 'Generalis')],
        track_visibility='onchange', required=True, string='Tipe Gelar')
    gelar_profesi_code = fields.One2many('sis.md.gelar_profesi.code', 'gelar_profesi', string="Code", track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

class GelarProfesiCode(models.Model):
    _name = 'sis.md.gelar_profesi.code'
    _inherit = 'mail.thread'
    _rec_name = 'title'
    _description = 'Kode Gelar Profesi'

    title = fields.Char(string='Nama', required=True, track_visibility='onchange')
    code = fields.Char(string='Kode', required=True, track_visibility='onchange')
    description = fields.Html(string='Deskripsi', required=True, track_visibility='onchange')
    gelar_profesi = fields.Many2one('sis.md.gelar_profesi', ondelete='restrict', string="Gelar Profesi", track_visibility='onchange', required=True)
    term = fields.Many2many('sis.md.skema_sertifikasi', string="Syarat Sertifikat", track_visibility='onchange')
    additional_term = fields.Selection(
        [('one_certificate', '1 Sertifikat Tambahan'),
         ('two_certificate', '2 Sertifikat Tambahan'),
         ('three_certificate', '3 Sertifikat Tambahan')],
        track_visibility='onchange', string='Syarat Tambahan')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

class TataTertib(models.Model):
    _name = 'sis.md.tata_tertib'
    _inherit = 'mail.thread'
    _rec_name = 'title'
    _description = 'Tata Tertib'

    title = fields.Char(string='Nama', required=True, track_visibility='onchange')
    metode_uji = fields.Many2one('sis.md.metode_uji', string="Metode Uji", required=True, track_visibility='onchange')
    description = fields.Html(string='Deskripsi', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

class Ebook(models.Model):
    _name = 'sis.md.weekday'
    _inherit = 'mail.thread'
    _rec_name = 'title'
    _description = 'Hari'

    title = fields.Char(string='Nama Hari', required=True, track_visibility='onchange')
    value = fields.Integer(string='Value', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

class License(models.Model):
    _name = 'sis.md.license'
    _inherit = 'mail.thread'
    _rec_name = 'schema'
    _description = 'Lisensi'

    schema = fields.Many2one('sis.md.skema_sertifikasi', required=True, string="Skema Sertifikasi", track_visibility='onchange')
    metode_uji = fields.Many2one('sis.md.metode_uji', string="Metode Uji", required=True, track_visibility='onchange')
    license_date = fields.Date(string="Tanggal Lisensi", track_visibility='onchange')
    expiration_date = fields.Date(string="Masa Berlaku", track_visibility='onchange')
    no_sk_license = fields.Char(string='No SK Lisensi', track_visibility='onchange')
    state = fields.Selection([
        ('draft', 'Draft'),
        ('confirmed', 'Confirm'),
        ('approved', 'Approve')
    ], string="Status", readonly=False, copy=False, default='draft')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

class PersyaratanFastTrack(models.Model):
    _name = 'sis.md.persyaratan_fast_track'
    _inherit = 'mail.thread'
    _rec_name = 'schema'
    _description = 'Persyaratan Fast Track'

    def _get_default_currency_id(self):
        return self.env.user.company_id.currency_id.id

    schema = fields.Many2one('sis.md.skema_sertifikasi', required=True, string="Skema Sertifikasi", track_visibility='onchange')
    jabatan = fields.Many2one('sis.md.jabatan', required=True, string="Jabatan", track_visibility='onchange')
    #jabatan = fields.Char(string='Jabatan', track_visibility='onchange')
    currency_id = fields.Many2one('res.currency', 'Mata Uang', default=_get_default_currency_id, required=True)
    min_nilai_aset = fields.Monetary(currency_field='currency_id', string='Minimum Nilai Asset', required=True, track_visibility='always')
    max_nilai_aset = fields.Monetary(currency_field='currency_id', string='Maksimum Nilai Asset', required=True, track_visibility='always')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

class Jabatan(models.Model):
    _name = 'sis.md.jabatan'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Jabatan'

    code = fields.Char(string='Kode Jabatan', help='Kode Jabatan', track_visibility='onchange', required=True)
    name = fields.Char(string='Nama Jabatan', track_visibility='onchange', required=True,
               help='Contoh: Customer Service, Pimpinan Cabang, dsb')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

class GeneralInfo(models.Model):
    _name = 'sis.md.general_info'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'General Information'

    name = fields.Char(string='Nama', track_visibility='onchange', required=True)
    video = fields.Text(string='Video Url', required=True, track_visibility='onchange')
    alamat = fields.Html(string='Alamat', required=True, track_visibility='onchange')
    kontak_sekretariat = fields.Html(string='Kontak Sekretariat', required=True, track_visibility='onchange')
    jadwal = fields.Html(string='Jadwal', required=True, track_visibility='onchange')

