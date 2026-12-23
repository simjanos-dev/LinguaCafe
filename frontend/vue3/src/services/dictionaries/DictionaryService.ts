import axios from 'axios'
import ApiCallService from '@services/ApiCallService'

import type { ApiCallResult } from '@src/types/apicall/ApiCallResult'
import type { LaravelResource } from '@lctypes/apicall/LaravelResource'
import type { Dictionary } from '@lctypes/dictionaries/Dictionary'

export default class DictionaryService {
    apiCallService: ApiCallService
    toastService: ReturnType<typeof useToast>

    constructor() {
        this.apiCallService = new ApiCallService()
        this.toastService = useToast()
    }

    async getAdminDictionaries(): Promise<ApiCallResult<Dictionary[]>> {
        try {
            const response = await axios<LaravelResource<Dictionary[]>>({
                method: 'GET',
                url: '/api/admin/dictionaries',
            })

            return {
                ok: true,
                data: response.data.data,
                status: response.status,
            }
        } catch (error: any) {
            return {
                ok: false,
                error: error ?? null,
                errorMessages: this.apiCallService.getErrorMessages(error),
                status: error?.response?.status ?? null,
            }
        }
    }

    async updateDictionary(id: number, dictionaryData: object): Promise<ApiCallResult<Dictionary>> {
        try {
            const response = await axios<Dictionary>({
                method: 'POST',
                url: `/api/admin/dictionaries/${id}`,
                data: dictionaryData,
            })

            return {
                ok: true,
                status: response.status,
            }
        } catch (error: any) {
            return {
                ok: false,
                error: error ?? null,
                errorMessages: this.apiCallService.getErrorMessages(error),
                status: error?.response?.status ?? null,
            }
        }
    }

    async deleteDictionary(id: number): Promise<ApiCallResult<null>> {
        try {
            const response = await axios({
                method: 'DELETE',
                url: `/api/admin/dictionaries/${id}`,
            })

            return {
                ok: true,
                status: response.status,
            }
        } catch (error: any) {
            return {
                ok: false,
                error: error ?? null,
                errorMessages: this.apiCallService.getErrorMessages(error),
                status: error?.response?.status ?? null,
            }
        }
    }
}
