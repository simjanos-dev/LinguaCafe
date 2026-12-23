import axios from 'axios'
import ApiCallService from '@services/ApiCallService'
import echo from '@services/Echo'
import store from '@store/Store'

import type { ApiCallResult } from '@src/types/apicall/ApiCallResult'
import type { LaravelResource } from '@lctypes/apicall/LaravelResource'
import type { DictionaryType } from '@lctypes/dictionaries/Dictionary'
import type { SupportedDictionaryFile } from '@lctypes/dictionaries/SupportedDictionaryFile'

export default class ImportDictionaryService {
    apiCallService: ApiCallService

    constructor() {
        this.apiCallService = new ApiCallService()
    }

    // data is null if the file is not a supported dictionary file
    async validateSupportedDictionaryFile(
        dictionaryFile: File
    ): Promise<ApiCallResult<null | SupportedDictionaryFile>> {
        try {
            const formData = new FormData()
            formData.append('dictionaryFile', dictionaryFile)

            const response = await axios<LaravelResource<null | SupportedDictionaryFile>>({
                method: 'POST',
                url: '/api/admin/dictionaries/import/validate',
                data: formData,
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

    async importSupportedDictionary(
        dictionary: SupportedDictionaryFile,
        onProgress: (importedRecords: number) => void
    ): Promise<ApiCallResult<void>> {
        const progressChannel = `dictionary-import-progress.${store.user?.uuid}`

        try {
            echo.private(progressChannel).listen(
                'DictionaryImportProgressedEvent',
                (message: { importedRecords: number }) => onProgress(message.importedRecords)
            )

            const response = await axios({
                method: 'POST',
                url: '/api/admin/dictionaries/import',
                data: {
                    dictionarySourceLanguage: dictionary.sourceLanguage,
                    dictionaryTargetLanguage: dictionary.targetLanguage,
                    dictionaryName: dictionary.name,
                    dictionaryDatabaseName: dictionary.databaseName,
                    dictionaryFileName: dictionary.fileName,
                },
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
        } finally {
            echo.leave(progressChannel)
        }
    }

    async importCustomDictionary(data: {
        file: File
        delimiter: string
        skipHeader: boolean
        name: string
        databaseName: string
        sourceLanguage: string
        targetLanguage: string
        color: string
    }): Promise<ApiCallResult<void>> {
        try {
            const formData = new FormData()
            formData.append('dictionary', data.file)
            formData.append('delimiter', data.delimiter)
            formData.append('skipHeader', String(data.skipHeader))
            formData.append('dictionaryName', data.name)
            formData.append('databaseName', data.databaseName)
            formData.append('sourceLanguage', data.sourceLanguage)
            formData.append('targetLanguage', data.targetLanguage)
            formData.append('color', data.color)

            const response = await axios({
                method: 'POST',
                url: '/api/admin/dictionaries/import/csv',
                data: formData,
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

    async storeApiDictionary(data: {
        type: DictionaryType
        name: string
        sourceLanguage: string
        targetLanguage: string
        color: string
        apiHost?: string
    }): Promise<ApiCallResult<void>> {
        try {
            const response = await axios({
                method: 'POST',
                url: '/api/admin/dictionaries/store-api',
                data: {
                    type: data.type,
                    name: data.name,
                    sourceLanguage: data.sourceLanguage,
                    targetLanguage: data.targetLanguage,
                    color: data.color,
                    api_host: data.apiHost,
                },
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
