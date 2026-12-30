# -*- coding: utf-8 -*-
import tempfile, base64, os
from odoo import models, fields, api, _
from odoo.exceptions import UserError, ValidationError
from datetime import datetime, date
from PIL import Image
from dateutil.relativedelta import relativedelta

class Institusi(models.Model):
    _name = 'sis.kontak.institusi'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Institusi'

    code = fields.Char(string='Kode Institusi', required=True, size=3, track_visibility='onchange')
    id_institusi = fields.Char(string='ID Institusi', required=False, size=3, track_visibility='onchange', help="Untuk kepentingan sistem akunting AST")
    code_kbli = fields.Char(string='Kode KBLI', required=False, help="Klasifikasi Baku Lapangan Usaha Indonesia (KBLI)", track_visibility='onchange')
    name = fields.Char(string='Nama Institusi', required=True, track_visibility='onchange')
    alias = fields.Char(string='Nama Alias Institusi', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    street = fields.Char()
    street2 = fields.Char()
    zip = fields.Char(change_default=True)
    city = fields.Many2one("sis.md.kota", string='Kota/Kabupaten', ondelete='restrict', store=True)
    state = fields.Many2one("sis.md.provinsi", string='Provinsi', ondelete='restrict', store=True)
    country = fields.Many2one('sis.md.negara', string='Negara', ondelete='restrict', store=True)

    phone = fields.Char()
    fax = fields.Char()

    nama_bank_va = fields.Char(string='Nama Bank', required=False, track_visibility='onchange')
    cabang_bank_va = fields.Char(string='Cabang Bank', required=False, track_visibility='onchange')
    norek_bank_va = fields.Char(string='No Rekening Bank', required=False, track_visibility='onchange')
    akun_bank_va = fields.Char(string='Nama Akun Bank', required=False, track_visibility='onchange')
    total_asset = fields.Char(string='Total Nilai Asset', required=False, track_visibility='onchange')

    category = fields.Selection([
        ('universitas', 'Universitas'),
        ('bank', 'Perusahaan Bank'),
        ('non-bank', 'Perusahaan Non-Bank'),
        ('lainnya', 'Institusi Lain')], required=True, track_visibility='onchange', string='Kategori', help="Lainnya: Untuk Asosiasi/Training Provider")
    
    tipe_institusi = fields.Many2one('sis.md.tipe_institusi', string="Tipe Institusi", ondelete='restrict', track_visibility='onchange', store=True)
    
    pic_institusi = fields.One2many('sis.kontak.pic_institusi', 'institusi', string="Penanggung Jawab (PIC)", track_visibility='onchange', store=True)
    peserta_uji = fields.One2many('sis.kontak.partner', 'institusi', string="Peserta Uji", track_visibility='onchange', domain=[('category','=','asesi')])

    # image: all image fields are base64 encoded and PIL-supported
    image = fields.Binary("Image", attachment=True,
        help="This field holds the image used as avatar for this contact, limited to 1024x1024px")
    
    @api.multi
    def _pic_count(self):
        for each in self:
            pic_ids = self.env['sis.kontak.pic_institusi'].sudo().search([('institusi', '=', each.id)])
            each.pic_count = len(pic_ids)

    @api.multi
    def pic_view(self):
        self.ensure_one()
        domain = [
            ('institusi', '=', self.id)]
        return {
            'name': _('PIC'),
            'domain': domain,
            'res_model': 'sis.kontak.pic_institusi',
            'type': 'ir.actions.act_window',
            'view_id': False,
            'view_mode': 'tree,form',
            'view_type': 'form',
            'help': _('''<p class="oe_view_nocontent_create">
                           Buatlah penanggung jawab (PIC)...
                        </p>'''),
            'limit': 80,
            'context': "{'default_institusi': '%s'}" % self.id
        }

    pic_count = fields.Integer(compute='_pic_count', string='# PIC')

    @api.multi
    def _asesi_count(self):
        for each in self:
            asesi_ids = self.env['sis.kontak.partner'].sudo().search([('institusi', '=', each.id)])
            each.asesi_count = len(asesi_ids)

    @api.multi
    def asesi_view(self):
        self.ensure_one()
        domain = [
            ('institusi', '=', self.id)]
        return {
            'name': _('Peserta Uji'),
            'domain': domain,
            'res_model': 'sis.kontak.partner',
            'type': 'ir.actions.act_window',
            'view_id': False,
            'view_mode': 'tree,form',
            'view_type': 'form',
            'help': _('''<p class="oe_view_nocontent_create">
                           Buatlah peserta uji...
                        </p>'''),
            'limit': 80,
            'context': "{'default_institusi': '%s'}" % self.id
        }

    asesi_count = fields.Integer(compute='_asesi_count', string='# Peserta Uji')          

    _sql_constraints = [
        ('name_uniq', 'unique (name)',
            'Nama Institusi harus tunggal/unik!'),
        ('code_uniq', 'unique (code)',
            'Kode Institusi harus tunggal/unik!')
    ]

    @api.onchange('country')
    def _onchange_country(self):
        if self.country:
            return {'domain': {'state': [('negara', '=', self.country.id)]}}
        else:
            return {'domain': {'state': []}}

    @api.onchange('state')
    def _onchange_state(self):
        if self.country:
            return {'domain': {'city': [('provinsi', '=', self.state.id)]}}
        else:
            return {'domain': {'city': []}}           
    
class PICInstitusi(models.Model):
    _name = 'sis.kontak.pic_institusi'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Penanggung Jawab (PIC)'

    name = fields.Char(string='Nama Lengkap', required=True, track_visibility='onchange')
    #bidang_uji = fields.Many2one('sis.md.bidang_uji', string="Bidang Uji", ondelete='restrict', track_visibility='onchange', store=True)
    bidang_uji = fields.Many2many('sis.md.bidang_uji', string="Bidang Uji", ondelete='restrict', track_visibility='onchange', store=True)

    street_invoice = fields.Char()
    street2_invoice = fields.Char()
    zip_invoice = fields.Char(change_default=True)
    city_invoice = fields.Many2one("sis.md.kota", string='Kota/Kabupaten', ondelete='restrict', store=True)
    state_invoice = fields.Many2one("sis.md.provinsi", string='Provinsi', ondelete='restrict', store=True)
    country_invoice = fields.Many2one('sis.md.negara', string='Negara', ondelete='restrict', store=True) 
    
    street_affirmation = fields.Char()
    street2_affirmation = fields.Char()
    zip_affirmation = fields.Char(change_default=True)
    city_affirmation = fields.Many2one("sis.md.kota", string='Kota/Kabupaten', ondelete='restrict', store=True)
    state_affirmation = fields.Many2one("sis.md.provinsi", string='Provinsi', ondelete='restrict', store=True)
    country_affirmation = fields.Many2one('sis.md.negara', string='Negara', ondelete='restrict', store=True) 
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')  

    email = fields.Char(string='Alamat email', required=True, track_visibility='onchange')
    password = fields.Char(string='Kata Sandi', size=20, required=True)
    phone = fields.Char()
    fax = fields.Char()
    mobile = fields.Char()
    passport = fields.Char(string='Passport', track_visibility='onchange')
    nik = fields.Char(string='Nomor Induk Kependudukan (KTP)', size=17, track_visibility='onchange')

    institusi = fields.Many2one('sis.kontak.institusi', string="Institusi", ondelete='restrict', track_visibility='onchange', store=True)
    is_atp = fields.Boolean(string='PIC Asosiasi/Training Provider?', default=False, required=True)
    #id_pengguna = fields.Many2one('res.users', string="User Access", ondelete='restrict', track_visibility='onchange', store=True)

    # image: all image fields are base64 encoded and PIL-supported
    image = fields.Binary("Image", attachment=True,
        help="This field holds the image used as avatar for this contact, limited to 1024x1024px")

    @api.depends('institusi')
    def _get_atp(self):
        for r in self:
            if r.institusi.category == 'lainnya':
                r.is_atp = True
            else:
                r.is_atp = False

    @api.onchange('institusi')
    def _onchange_institusi(self):
        if self.institusi:
            if self.institusi.category == 'lainnya':
                self.is_atp = True
            else:
                self.is_atp = False

    @api.onchange('country_invoice')
    def _onchange_country_invoice(self):
        if self.country_invoice:
            return {'domain': {'state_invoice': [('negara', '=', self.country_invoice.id)]}}
        else:
            return {'domain': {'state_invoice': []}}

    @api.onchange('state_invoice')
    def _onchange_state(self):
        if self.country_invoice:
            return {'domain': {'city_invoice': [('provinsi', '=', self.state_invoice.id)]}}
        else:
            return {'domain': {'city_invoice': []}}

    @api.onchange('country_affirmation')
    def _onchange_country_affirmation(self):
        if self.country_affirmation:
            return {'domain': {'state_affirmation': [('negara', '=', self.country_affirmation.id)]}}
        else:
            return {'domain': {'state_affirmation': []}}

    @api.onchange('state_affirmation')
    def _onchange_state(self):
        if self.country_affirmation:
            return {'domain': {'city_affirmation': [('provinsi', '=', self.state_affirmation.id)]}}
        else:
            return {'domain': {'city_affirmation': []}}

    _sql_constraints = [
        ('name_bidang_uji_uniq', 'unique (name, bidang_uji)', 'Nama PIC berdasarkan Bidang Uji harus tunggal/unik!')
    ]

class Partner(models.Model):
    _name = 'sis.kontak.partner'
    _inherit = 'mail.thread'
    _rec_name = 'nia'
    _description = 'Kontak'
    
    no_urut = fields.Char(string='Nomor Urut', readonly=True, size=5, track_visibility='onchange')
    passport = fields.Char(string='Passport', track_visibility='onchange')
    nia = fields.Char(string='Nomor Induk Asesi', size=20, track_visibility='onchange')
    #nia = fields.Char(string='Nomor Induk Asesi', readonly=False, store=True, compute='_get_nia', size=20, track_visibility='onchange')
    #nia = fields.Char(string='Nomor Induk Asesi', readonly=False, store=True, size=20, track_visibility='onchange')
    nik = fields.Char(string='Nomor Induk Kependudukan (KTP)', size=17, track_visibility='onchange')
    no_met = fields.Char(string='Nomor MET. Asesor', track_visibility='onchange', help="Nomor Metodologi Asesor dari BNSP")
    npwp = fields.Char(string='NPWP', track_visibility='onchange', help="Nomor Pokok Wajib Pajak")
    name = fields.Char(string='Nama Lengkap', required=True, track_visibility='onchange')
    mother_name = fields.Char(string='Nama Ibu Kandung', size=100, track_visibility='onchange')
    nationality = fields.Selection([('Warga Negara Indonesia', 'Warga Negara Indonesia'),('Warga Negara Asing', 'Warga Negara Asing')], track_visibility='onchange', string='Kebangsaan')
    gender = fields.Selection([('Laki-laki', 'Laki-laki'),('Perempuan', 'Perempuan')], track_visibility='onchange', string='Jenis Kelamin')
    gender_BNSP = fields.Char(string='Jenis Kelamin (L/P)', compute='_get_gender_bnsp', size=1)
    category = fields.Selection([('asesi', 'Peserta Uji'),('asesor', 'Asesor'),('expert', 'Tenaga Ahli')], required=True, track_visibility='onchange', string='Kategori')
    payment = fields.Selection([('Pribadi', 'Pribadi'),('Institusi', 'Institusi')], string='Tipe Pembayaran', track_visibility='onchange')
    dob = fields.Date(string='Tanggal Lahir', track_visibility='onchange')
    pob = fields.Char(string='Tempat Lahir', track_visibility='onchange')
    no_id_partner = fields.Char(string='No. ID Karyawan/No. ID Mahasiswa', track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    street = fields.Char(track_visibility='onchange')
    street2 = fields.Char(track_visibility='onchange')
    zip = fields.Char(change_default=True)
    city = fields.Many2one("sis.md.kota", string='Kota Kabupaten', track_visibility='onchange', ondelete='restrict', store=True)
    state = fields.Many2one("sis.md.provinsi", string='Provinsi', track_visibility='onchange', ondelete='restrict', store=True)
    country = fields.Many2one('sis.md.negara', string='Negara', track_visibility='onchange', ondelete='restrict', store=True)
    full_street_add = fields.Char(string='Tempat Tinggal', compute='_get_full_street_add')

    last_education = fields.Many2one("sis.kontak.strata_pendidikan", string='Pendidikan Terakhir', track_visibility='onchange', ondelete='restrict', store=True)
    current_work_classification = fields.Many2one("sis.kontak.klasifikasi_pekerjaan", string='Klasifikasi Pekerjaan', track_visibility='onchange', ondelete='restrict', store=True)
    
    email = fields.Char(string='Alamat Email', required=True, track_visibility='onchange')
    password = fields.Char(string='Kata Sandi', size=20, required=True)
    work_phone = fields.Char(track_visibility='onchange')
    work_fax = fields.Char(track_visibility='onchange')
    work_mobile = fields.Char(track_visibility='onchange')
    pekerjaan = fields.One2many('sis.kontak.pekerjaan', 'partner', string="Pekerjaan", track_visibility='onchange', store=True)
    klasifikasi = fields.One2many('sis.kontak.klasifikasi', 'partner', string="Klasifikasi", track_visibility='onchange', store=True)
    login_history = fields.One2many('sis.kontak.login', 'partner', string="Riwayat Login", track_visibility='onchange', store=True)
    
    personal_phone = fields.Char(track_visibility='onchange')
    personal_mobile = fields.Char(track_visibility='onchange')
    pendidikan = fields.One2many('sis.kontak.pendidikan', 'partner', string="Pendidikan", track_visibility='onchange', store=True)
        
    tipe_asesi = fields.Many2one('sis.md.tipe_asesi', string="Tipe Peserta Uji", ondelete='restrict', track_visibility='onchange', store=True)
    institusi = fields.Many2one('sis.kontak.institusi', string="Institusi", ondelete='restrict', track_visibility='onchange', store=True)
    
    registered_by = fields.Many2one('sis.kontak.institusi', store=True, string="Didaftarkan oleh", track_visibility='onchange', domain="[('active','=',True)]", help="Perusahaan yang mendaftarkan peserta ybs")
    registered_by_pic = fields.Many2one('sis.kontak.pic_institusi', store=True, string="PIC", track_visibility='onchange', domain="[('active','=',True)]", help="PIC yang mendaftarkan peserta ybs")
    
    #id_pengguna = fields.Many2one('res.users', string="User Access", ondelete='restrict', track_visibility='onchange', store=True)

    # image: all image fields are base64 encoded and PIL-supported
    image = fields.Binary("Image", attachment=True,
        help="This field holds the image used as avatar for this contact, limited to 1024x1024px")
    #image_url = fields.Char(string="Image URL", compute='_get_image_url', help='Automatically generated')

    #esign
    path_signature_draw = fields.Char(string='Signature Draw', track_visibility='onchange')
    path_signature_upload = fields.Char(string='Signature Upload', track_visibility='onchange')
    default_signature = fields.Selection([('draw', 'Draw'), ('upload', 'Upload')], track_visibility='onchange', string='Default Signature')

    @api.onchange('country')
    def _onchange_country(self):
        if self.country:
            return {'domain': {'state': [('negara', '=', self.country.id)]}}
        else:
            return {'domain': {'state': []}}

    @api.onchange('state')
    def _onchange_state(self):
        if self.country:
            return {'domain': {'city': [('provinsi', '=', self.state.id)]}}
        else:
            return {'domain': {'city': []}}

    @api.onchange('registered_by')
    def _onchange_registered_by(self):
        if self.registered_by:
            return {'domain': {'registered_by_pic': [('institusi', '=', self.registered_by.id)]}}
        else:
            return {'domain': {'registered_by_pic': []}}

    @api.multi
    def _document_count(self):
        for each in self:
            document_ids = self.env['sis.kontak.dokumen'].sudo().search([('partner', '=', each.id)])
            each.document_count = len(document_ids)

    @api.multi
    def document_view(self):
        self.ensure_one()
        domain = [
            ('partner', '=', self.id)]
        return {
            'name': _('Dokumen'),
            'domain': domain,
            'res_model': 'sis.kontak.dokumen',
            'type': 'ir.actions.act_window',
            'view_id': False,
            'view_mode': 'tree,form',
            'view_type': 'form',
            'help': _('''<p class="oe_view_nocontent_create">
                           Buatlah dokumen...
                        </p>'''),
            'limit': 80,
            'context': "{'default_partner': '%s'}" % self.id
        }

    document_count = fields.Integer(compute='_document_count', string='# Dokumen')     

    _sql_constraints = [
        #('nia_uniq', 'unique (nia)', 'Nomor Induk Asesi (NIA) harus tunggal/unik!'),
        #('nik_uniq', 'unique (nik)', 'Nomor Induk Kependudukan (NIK) harus tunggal/unik!'),
        #('email_uniq', 'unique (email)', 'Alamat surel (email) harus tunggal/unik!'),
        ('email_uniq', 'unique (email)', 'Email harus tunggal/unik!'),
        ('nia_nik_email_uniq', 'unique (nia, nik, email)', 'Email berdasarkan Nomor Induk Kependudukan (NIK) dan Nomor Induk Asesi (NIA) harus tunggal/unik!')
    ]
    # Constraints for sis_kontak_partner (status: hold)
    #('nia_nik_email_uniq', 'unique (nia, nik, email)', 'Email berdasarkan Nomor Induk Kependudukan (NIK) dan Nomor Induk Asesi (NIA) harus tunggal/unik!')

    @api.depends('street', 'street2')
    def _get_full_street_add(self):
        for r in self:
            if r.street and r.street2:
                upper_street = (r.street).upper()
                upper_street2 = (r.street2).upper()
                r.full_street_add = str(upper_street) + str(upper_street2)
            elif r.street and not r.street2:
                street = r.street.encode('utf-8')
                upper_street = (street).upper()
                r.full_street_add = str(upper_street)

    @api.depends('gender')
    def _get_gender_bnsp(self):
        for r in self:
            if not r.gender:
                r.gender_BNSP = ''
            elif r.gender == 'Laki-laki':
                r.gender_BNSP = 'L'
            elif r.gender == 'Perempuan':
                r.gender_BNSP = 'P'

    # @api.depends('no_urut')
    # def _get_nia(self):
    #     for r in self:
    #         #hanya diambil 2 digit tahun belakang
    #         year = str(datetime.now().year)
    #         no_year = year[2:]
    #         if not r.nia:
    #             if r.no_urut:
    #                 r.nia = str(r.no_urut) + str(no_year)

    @api.model
    def create(self, vals):
        partner = super(Partner, self).create(vals)
        no_urut = self.env['ir.sequence'].next_by_code('sis.kontak.partner_no_seq')
        year = str(datetime.now().year)
        no_year = year[2:]
        if not partner.nia:
            nia = str(no_urut) + str(no_year)

        partner['no_urut'] = no_urut or ''
        partner['nia'] = nia or ''
        return partner

# class Jabatan(models.Model):
#     _name = 'sis.kontak.jabatan'
#     _inherit = 'mail.thread'
#     _rec_name = 'name'
#     _description = 'Jabatan'
#
#     code = fields.Char(string='Kode Jabatan', help='Kode Jabatan', track_visibility='onchange', required=True)
#     name = fields.Char(string='Nama Jabatan', track_visibility='onchange', required=True,
#                help='Contoh: Customer Service, Pimpinan Cabang, dsb')
#     active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

class KlasifikasiPekerjaan(models.Model):
    _name = 'sis.kontak.klasifikasi_pekerjaan'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Klasifikasi Pekerjaan'

    code = fields.Char(string='Kode Klasifikasi Pekerjaan', help='Kode Klasifikasi Pekerjaan', track_visibility='onchange', required=True)
    name = fields.Char(string='Nama Klasifikasi Pekerjaan', track_visibility='onchange', required=True,
               help='Contoh: Karyawan BUMN, Karyawan Swasta, dsb')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

class Pekerjaan(models.Model):
    _name = 'sis.kontak.pekerjaan'
    _inherit = 'mail.thread'
    _rec_name = 'jabatan'
    _description = 'Pekerjaan'

    year_in = fields.Date(string='Bekerja dari', track_visibility='onchange', help="Tahun masuk", required=True)
    year_out = fields.Date(string='Bekerja sampai', track_visibility='onchange', help="Tahun keluar")
    is_current = fields.Boolean(string='Aktif', default=False, track_visibility='onchange')

    institusi = fields.Many2one('sis.kontak.institusi', string='Institusi', ondelete='restrict', store=True)
    #jabatan = fields.Many2one('sis.kontak.jabatan', string='Jabatan', ondelete='restrict', store=True)
    jabatan = fields.Char(string='Jabatan')
    partner = fields.Many2one('sis.kontak.partner', string='Partner', ondelete='restrict', store=True)
    klasifikasi_pekerjaan = fields.Many2one('sis.kontak.klasifikasi_pekerjaan', string='Klasifikasi', ondelete='restrict', store=True)
    is_magang = fields.Boolean(string='Magang', default=False, track_visibility='onchange')
    no_sk_magang = fields.Char(string='Nomor SK Magang')
    is_one_level_below_director = fields.Boolean(string='1 level di bawah direksi', default=False, track_visibility='onchange')
    posisi = fields.Many2one('sis.kontak.jabatan', string="Posisi", track_visibility='onchange')

    def _check_valid_magang(self):
        for r in self:
            if r.is_magang:
                if r.partner.dob:
                    dob = datetime.strptime(r.partner.dob, '%Y-%m-%d')
                    diff = datetime.now().year - dob.year
                    if diff > 23:
                        return False
                else:
                    return False
        return True

    _constraints = [
        (_check_valid_magang, ('Magang hanya berlaku untuk peserta di bawah usia 23 tahun'), ['is_magang'])
    ]
    
class StrataPendidikan(models.Model):
    _name = 'sis.kontak.strata_pendidikan'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Strata Pendidikan'

    code = fields.Char(string='Kode Strata Pendidikan', help='Contoh: S1, D3, dst', track_visibility='onchange', required=True)
    name = fields.Char(string='Nama Strata Pendidikan', track_visibility='onchange', required=True,
               help='Contoh: Strata 1 (S1), Doktor (S3), dsb')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

class Pendidikan(models.Model):
    _name = 'sis.kontak.pendidikan'
    _inherit = 'mail.thread'
    _rec_name = 'kompetensi'
    _description = 'Pendidikan'

    year_in = fields.Char(string='Tahun Masuk', size=4, track_visibility='onchange', help="Tahun masuk", required=True)
    year_out = fields.Char(string='Tahun Lulus', size=4, track_visibility='onchange', help="Tahun lulus")
    kompetensi = fields.Char(string='Jurusan', track_visibility='onchange', required=True)
    is_current = fields.Boolean(string='Aktif', default=False, track_visibility='onchange')

    institusi = fields.Many2one('sis.kontak.institusi', string='Institusi', ondelete='restrict', store=True)
    strata_pendidikan = fields.Many2one('sis.kontak.strata_pendidikan', string='Strata', ondelete='restrict', store=True)
    partner = fields.Many2one('sis.kontak.partner', string='Partner', ondelete='restrict', store=True)

class Klasifikasi(models.Model):
    _name = 'sis.kontak.klasifikasi'
    _inherit = 'mail.thread'
    _rec_name = 'skema_sertifikasi'
    _description = 'Klasifikasi Asesor'

    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    skema_sertifikasi = fields.Many2one('sis.md.skema_sertifikasi', string='Skema Sertifikasi', ondelete='restrict', store=True)
    partner = fields.Many2one('sis.kontak.partner', string='Asesor', ondelete='restrict', store=True)    
