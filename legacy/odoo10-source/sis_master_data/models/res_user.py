from odoo import models, fields, api

class ResUsersNoReg(models.Model):
    _inherit = 'res.users'
    no_reg = fields.Char(string='No Reg', default='')