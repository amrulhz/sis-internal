# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math

class Asesmen4Api(models.Model):
    _name = 'sis.asesmen4.api'
    _description = 'SIS Asesmen4 API'

    ### FROM 3B - MAPA 02
    @api.model
    def post_mapa2(self, user_type, user_id, params=None):
        if user_id and params:
            id = params['assessmentId']
            invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
            if invalid:
                return invalid

            asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
            if asesmen:
                for a in asesmen:
                    if user_type == 'asesi':
                        if 'currentAsesiStep' in params:
                            a.write({'current_asesi_step': params['currentAsesiStep']})
                    else: # asesor
                        if 'currentAsesorStep' in params:
                            a.write({'current_asesor_step': params['currentAsesorStep']})
                return self.env['sis.asesmen.api']._general_return(200, 'success', '')

        return self.env['sis.asesmen.api']._general_return(400, 'RPC:Proses pembuatan data mapa, gagal.')

