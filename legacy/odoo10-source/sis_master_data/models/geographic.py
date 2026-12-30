# -*- coding: utf-8 -*-

from odoo import models, fields, api

@api.model
def location_name_search(self, name='', args=None, operator='ilike', limit=100):
    if args is None:
        args = []

    records = self.browse()
    if len(name) == 2:
        records = self.search([('code', 'ilike', name)] + args, limit=limit)

    search_domain = [('name', operator, name)]
    if records:
        search_domain.append(('id', 'not in', records.ids))
    records += self.search(search_domain + args, limit=limit)

    # the field 'display_name' calls name_get() to get its value
    return [(record.id, record.display_name) for record in records]

class Negara(models.Model):
    _name = 'sis.md.negara'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _order = 'name'
    _description = 'Negara'

    code = fields.Char(string='Kode Negara', required=True, track_visibility='onchange', size=2, help='The ISO country code in two chars. \nYou can use this field for quick search.')
    name = fields.Char(string='Nama Negara', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    provinsi = fields.One2many('sis.md.provinsi', 'negara', string='Provinsi', track_visibility='onchange', store=True)

    _sql_constraints = [
        ('name_uniq', 'unique (name)',
            'Nama negara harus tunggal/unik!'),
        ('code_uniq', 'unique (code)',
            'Kode negara harus tunggal/unik!')
    ]

    name_search = location_name_search

    @api.model
    def create(self, vals):
        if vals.get('code'):
            vals['code'] = vals['code'].upper()
        return super(Negara, self).create(vals)

    @api.multi
    def write(self, vals):
        if vals.get('code'):
            vals['code'] = vals['code'].upper()
        return super(Negara, self).write(vals)

class Provinsi(models.Model):
    _name = 'sis.md.provinsi'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _order = 'code'
    _description = 'Provinsi'

    negara = fields.Many2one('sis.md.negara', string='Negara', track_visibility='onchange', required=True, store=True)

    code = fields.Char(string='Kode Provinsi', help='Kode Provinsi', track_visibility='onchange', required=True)
    name = fields.Char(string='Nama Provinsi', track_visibility='onchange', required=True,
               help='Bagian administrasi di bawah Negara. Contoh: Provinsi, Fed. State, Departement, Canton')
    
    kota = fields.One2many('sis.md.kota', 'provinsi', string='Kota', track_visibility='onchange', store=True)
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    name_search = location_name_search

    _sql_constraints = [
        ('name_code_uniq', 'unique(negara, code)', 'Kode Provinsi di suatu Negara harus tunggal/unik!')
    ]

class Kota(models.Model):
    _name = 'sis.md.kota'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _order = 'code'
    _description = 'Kota/Kabupaten'

    provinsi = fields.Many2one('sis.md.provinsi', string='Provinsi', track_visibility='onchange', required=True, store=True)

    code = fields.Char(string='Kode Kota/Kabupaten', track_visibility='onchange', help='Kode Kota/Kabupaten', required=True)
    name = fields.Char(string='Nama Kota/Kabupaten', track_visibility='onchange', required=True,
               help='Bagian administrasi di bawah Provinsi. Contoh: Kota, Kabupaten')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    name_search = location_name_search

    _sql_constraints = [
        ('name_code_uniq', 'unique(provinsi, code)', 'Kode Kota/Kabupaten di suatu Provinsi harus tunggal/unik!')
    ]