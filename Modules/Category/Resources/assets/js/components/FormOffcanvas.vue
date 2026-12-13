<template>
  <form @submit="formSubmit">
    <div class="offcanvas offcanvas-end" tabindex="-1" id="form-offcanvas" aria-labelledby="form-offcanvasLabel">
      <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="form-offcanvasLabel">
            <template v-if="currentId != 0">
                <span v-if="parent_id !== null">{{editNestedTitle}}</span> <span v-else>{{editTitle}}</span>
            </template>
            <template v-else>
                <span v-if="parent_id !== null">{{createNestedTitle}}</span> <span v-else>{{createTitle}}</span>
            </template>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
      </div>
      <div class="offcanvas-body">
        <div class="row">
          <div class="col-12">
            <div class="form-group">
              <div class="text-center">
                <img :src="ImageViewer || defaultImage" alt="feature-image" class="img-fluid mb-2 avatar-140 avatar-rounded" />
                <div v-if="validationMessage" class="text-danger mb-2">{{ validationMessage }}</div>
                <div class="d-flex align-items-center justify-content-center gap-2">
                  <input type="file" ref="profileInputRef" class="form-control d-none" id="feature_image" name="feature_image" @change="fileUpload" accept=".jpeg, .jpg, .png, .gif" />
                  <label class="btn btn-info" for="feature_image">{{ $t('messages.upload') }}</label>
                  <input type="button" class="btn btn-danger" name="remove" :value="$t('messages.remove')" @click="removeLogo()" v-if="ImageViewer" />
                </div>
              </div>
            </div>

            <div class="form-group" v-if="isSubCategory">
              <label for="category" class="form-label">{{$t('category.lbl_parent_category')}}</label>
              <Multiselect v-bind="singleSelectOption" v-model="parent_id" :value="parent_id"  :placeholder="$t('category.placeholder_parent_category')" :options="categories"></Multiselect>
            </div>
            <InputField
              :is-required="true"
              :label="$t('category.lbl_name') + ' ' + $t('settings.translate.ar')"
              :placeholder="$t('category.placeholder_name')"
              v-model="nameAr"
              :error-message="nameArError"
              :error-messages="errorMessages['name'] && errorMessages['name']['ar']"
            />

            <InputField
              :is-required="true"
              :label="$t('category.lbl_name') + ' ' + $t('settings.translate.en')"
              :placeholder="$t('category.placeholder_name')"
              v-model="nameEn"
              :error-message="nameEnError"
              :error-messages="errorMessages['name'] && errorMessages['name']['en']"
            />

            <InputField
              :label="$t('category.lbl_calendar_color')"
              type="color"
              v-model="calendar_color"
              :error-message="errors.calendar_color"
              :error-messages="errorMessages['calendar_color']"
            />

            <div class="form-group">
              <label class="form-label">{{$t('category.lbl_booking_hours')}}</label>
              <div class="row g-2">
                <div class="col-6">
                  <InputField
                    :label="$t('category.lbl_from')"
                    type="time"
                    v-model="booking_start_time"
                    :error-message="errors.booking_start_time"
                    :error-messages="errorMessages['booking_start_time']"
                  />
                </div>
                <div class="col-6">
                  <InputField
                    :label="$t('category.lbl_to')"
                    type="time"
                    v-model="booking_end_time"
                    :error-message="errors.booking_end_time"
                    :error-messages="errorMessages['booking_end_time']"
                  />
                </div>
              </div>
              <small class="text-muted">{{$t('category.booking_hours_hint')}}</small>
            </div>

            <BranchBookingHoursField v-model="branch_booking_hours"></BranchBookingHoursField>

            <div v-for="field in customefield" :key="field.id">
              <FormElement v-model="custom_fields_data" :name="field.name" :label="field.label" :type="field.type" :required="field.required" :options="field.value"  :field_id="field.id"  ></FormElement>
            </div>
            <div class="form-group">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label">
                        {{ $t('service.lbl_visible_home') }}
                    </label>
                    <div class="form-check form-switch">
                      <input
                        class="form-check-input"
                        type="checkbox"
                        v-model="is_visible"
                        :true-value="1"
                        :false-value="0"
                      />
                    </div>
                </div>
            </div>

            <div class="form-group">
              <div class="d-flex justify-content-between align-items-center">
                <label class="form-label" for="category-is-gift-card">كرت هدية</label>
                <div class="form-check form-switch">
                  <input class="form-check-input" :value="1" name="is_gift_card" id="category-is-gift-card" type="checkbox" v-model="is_gift_card" />
                </div>
              </div>
            </div>

            <div class="form-group">
              <div class="d-flex justify-content-between align-items-center">
                <label class="form-label" for="category-is-online">اونلاين</label>
                <div class="form-check form-switch">
                  <input class="form-check-input" :value="1" name="is_online" id="category-is-online" type="checkbox" v-model="is_online" />
                </div>
              </div>
            </div>

            <div class="form-group">
              <div class="d-flex justify-content-between align-items-center">
                <label class="form-label" for="category-status">{{$t('category.lbl_status')}}</label>
                <div class="form-check form-switch">
                  <input class="form-check-input" :value="1" name="status" id="category-status" type="checkbox" v-model="status" />
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    <FormFooter :IS_SUBMITED="IS_SUBMITED"></FormFooter>
    </div>
  </form>
</template>

<script setup>
const __tr = (key) => (window.localMessagesUpdate && window.localMessagesUpdate[key]) || key;
import { onMounted, onUnmounted, ref, watch } from 'vue'
import { INDEX_LIST_URL, EDIT_URL, STORE_URL, UPDATE_URL } from '../constant/category'
import { useField, useForm } from 'vee-validate'
import { useI18n } from 'vue-i18n'

import * as yup from 'yup'
import { readFile } from '@/helpers/utilities'
import { useRequest } from '@/helpers/hooks/useCrudOpration'
import { buildMultiSelectObject } from '@/helpers/utilities'

import FormHeader from '@/vue/components/form-elements/FormHeader.vue'
import FormFooter from '@/vue/components/form-elements/FormFooter.vue'
import InputField from '@/vue/components/form-elements/InputField.vue'
import BranchBookingHoursField from '@/vue/components/form-elements/BranchBookingHoursField.vue'
import FormElement from '@/helpers/custom-field/FormElement.vue'




// props
const props = defineProps({
  createTitle: { type: String, default: '' },
  editTitle: { type: String, default: '' },
  createNestedTitle: { type: String, default: '' },
  editNestedTitle: { type: String, default: '' },
  defaultImage: { type: String, default: 'https://dummyimage.com/600x300/cfcfcf/000000.png' },
  customefield: { type: Array, default: () => [] },
  categoryId: { type: Number, default: 0 },
  currentId: { type: Number, default: 0 },
  isSubCategory: { type: Boolean, default: false },
})

const { getRequest, storeRequest, updateRequest } = useRequest()

const singleSelectOption = ref({
  closeOnSelect: true,
  searchable: true
})
const categories = ref([])
const category_name = ref(null)
const validationMessage = ref('');

const getCategories = () => {
  getRequest({ url: INDEX_LIST_URL }).then((res) => (categories.value = buildMultiSelectObject(res, { value: 'id', label: 'name' })))
}

// Edit Form Or Create Form
const currentId = ref(0)
const updatecurrentId = (e) => {
  setFormData(defaultData())
  currentId.value = Number(e.detail.form_id)
  parent_id.value = e.detail.parent_id || null
  category_name.value = null
  if(props.isSubCategory) {
    getCategories()
    parent_id.value = -1
  }
}
watch(
  currentId,
  () => {
    if (currentId.value > 0) {
      getRequest({ url: EDIT_URL, id: currentId.value }).then((res) => res.status && setFormData(res.data))
    } else {
      setFormData(defaultData())
    }
  },
  { deep: true }
)

onMounted(() => document.addEventListener('crud_change_id', updatecurrentId))
onUnmounted(() => document.removeEventListener('crud_change_id', updatecurrentId))

/*
 * Form Data & Validation & Handeling
 */

// File Upload Function
const ImageViewer = ref(null)
const profileInputRef = ref(null)
const fileUpload = async (e) => {
  let file = e.target.files[0];
  const allowedTypes = ['image/jpeg', 'image/png'];
  const maxSizeInMB = 2;
  const maxSizeInBytes = maxSizeInMB * 1024 * 1024;

  if (!allowedTypes.includes(file.type)) {
    window.errorSnackbar(__tr('Only JPG, JPEG, and PNG files are allowed.')); 
   profileInputRef.value.value = ''; // Clear the file input
    return;
  }

  if (file) {
    if (file.size > maxSizeInBytes) {
      // File is too large
      validationMessage.value = `File size exceeds ${maxSizeInMB} MB. Please upload a smaller file.`;
      // Clear the file input
      profileInputRef.value.value = '';
      return;
    }

    await readFile(file, (fileB64) => {
      ImageViewer.value = fileB64;
      profileInputRef.value.value = '';
      validationMessage.value = ''; 
    });
    feature_image.value = file;
  } else {
    validationMessage.value = '';
  }

};


// Function to delete Images
const removeImage = ({ imageViewerBS64, changeFile }) => {
  imageViewerBS64.value = null
  changeFile.value = null
}

const removeLogo = () => removeImage({ imageViewerBS64: ImageViewer, changeFile: feature_image })


// Default FORM DATA
const defaultData = () => {
  ImageViewer.value = props.defaultImage
  errorMessages.value = {}
  return {
     name: {
        ar: '',
        en: ''
      },
    parent_id: props.categoryId ?? null,
    is_visible: 0,
    status: true,
    is_gift_card: true,
    is_online: true,
    calendar_color: '#BF9456',
    booking_start_time: '',
    booking_end_time: '',
    branch_booking_hours: [],
    feature_image: null,
    custom_fields_data: {
    }
  }
}

//  Reset Form
const setFormData = (data) => {
  if(data.feature_image === props.defaultImage) {
      ImageViewer.value = null;
    }
    else {
      ImageViewer.value = data.feature_image;
    }
  category_name.value = data.category_name
  let parsedName = { ar: '', en: '' }

  try {
    if (typeof data.name === 'string') {
      parsedName = JSON.parse(data.name)
    } else if (typeof data.name === 'object' && data.name !== null) {
      parsedName = {
        ar: data.name.ar ?? '',
        en: data.name.en ?? ''
      }
    }
  } catch (e) {
    console.warn('Invalid JSON name field:', data.name)
  }
  resetForm({
    values: {
      name: parsedName,
      parent_id: data.parent_id,
      is_visible: data.is_visible ?? 0,
      status: data.status ? true : false,
      is_gift_card: data.is_gift_card !== 0 ? true : false,
      is_online: data.is_online !== 0 ? true : false,
      calendar_color: data.calendar_color || '#BF9456',
      booking_start_time: data.booking_start_time ? String(data.booking_start_time).slice(0, 5) : '',
      booking_end_time: data.booking_end_time ? String(data.booking_end_time).slice(0, 5) : '',
      branch_booking_hours: Array.isArray(data.branch_booking_hours) ? data.branch_booking_hours : [],
      feature_image: data.feature_image,
      custom_fields_data: data.custom_field_data
    }
  })
}

// Reload Datatable, SnackBar Message, Alert, Offcanvas Close
const errorMessages = ref({})

const reset_datatable_close_offcanvas = (res) => {
  IS_SUBMITED.value = false
  if (res.status) {
    window.successSnackbar(res.message)
    renderedDataTable.ajax.reload(null, false)
    bootstrap.Offcanvas.getInstance('#form-offcanvas').hide()
    setFormData(defaultData())
    removeImage({ imageViewerBS64: ImageViewer, changeFile: feature_image })
  } else {
    window.errorSnackbar(res.message)
    errorMessages.value = res.all_message
  }
}

const { t } = useI18n()
const numberRegex = /^\d+$/;
const specialCharsRegex = /[!@#$%^&*(),.?":{}|<>\-_;'\/+=\[\]\\]/;
// Validations
const validationSchema = yup.object({
  name: yup.object({
      ar: yup.string()
        .required('Arabic name is required')
        .test('is-valid-ar', 'Arabic name must not contain numbers or special characters', value =>
          value && !specialCharsRegex.test(value) && !numberRegex.test(value)
        ),
      en: yup.string()
        .required('English name is required')
        .test('is-valid-en', 'English name must not contain numbers or special characters', value =>
          value && !specialCharsRegex.test(value) && !numberRegex.test(value)
        )
    }),
  calendar_color: yup
    .string()
    .nullable()
    .matches(/^#(?:[0-9a-fA-F]{3}){1,2}$/, 'Category color must be a valid hex color'),
  booking_start_time: yup
    .string()
    .nullable()
    .test('pair', t('category.booking_hours_pair_required'), function (value) {
      return !!value === !!this.parent.booking_end_time
    }),
  booking_end_time: yup
    .string()
    .nullable()
    .test('after-start', t('category.booking_hours_end_after_start'), function (value) {
      const start = this.parent.booking_start_time
      return !value || !start || value > start
    })
})


const { handleSubmit, errors, resetForm } = useForm({ validationSchema })

// const { value: name } = useField('name')
const { value: nameAr, errorMessage: nameArError } = useField('name.ar')
const { value: nameEn, errorMessage: nameEnError } = useField('name.en')
const { value: parent_id } = useField('parent_id')
const { value: status } = useField('status')
const { value: is_gift_card } = useField('is_gift_card')
const { value: is_online } = useField('is_online')
const { value: calendar_color } = useField('calendar_color')
const { value: booking_start_time } = useField('booking_start_time')
const { value: booking_end_time } = useField('booking_end_time')
const { value: branch_booking_hours } = useField('branch_booking_hours')
const { value: is_visible } = useField('is_visible')
const { value: feature_image } = useField('feature_image')
const { value: custom_fields_data } = useField('custom_fields_data')

// Form Submit
const IS_SUBMITED = ref(false)
const formSubmit = handleSubmit((values) => {
  if(IS_SUBMITED.value) return false
  IS_SUBMITED.value = true
  values.name = JSON.stringify(values.name); 
  values.custom_fields_data = JSON.stringify(values.custom_fields_data)
  values.branch_booking_hours = JSON.stringify(values.branch_booking_hours || [])
  if (currentId.value > 0) {
    updateRequest({ url: UPDATE_URL, id: currentId.value, body: values, type: 'file' }).then((res) => reset_datatable_close_offcanvas(res))
  } else {
    storeRequest({ url: STORE_URL, body: values, type: 'file' }).then((res) => reset_datatable_close_offcanvas(res))
  }
})
</script>
