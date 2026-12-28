<?php

namespace App\Modules\Core\Repositories;

use Carbon\Carbon;

class CommonFilterRepository
{
    /**
     * Filter with direct fields on the query
     *
     * @param  mixed  $query
     * @param  string  $field
     * @param  mixed  $value
     * @return mixed
     */
    public function filterWithDirectFields($query, $field, $value)
    {
        if ($value == '' || $value == []) {
            return $query;
        }

        if (is_array($value)) {
            return $query->whereIn($field, $value);
        }

        return $query->where($field, $value);
    }

    /**
     * Filter a direct boolean field. Empty values are ignored; false is applied.
     *
     * @param  mixed  $query
     * @param  string  $field
     * @param  mixed  $value
     * @return mixed
     */
    public function filterWithBooleanFields($query, $field, $value)
    {
        if ($value === null || $value === '') {
            return $query;
        }

        $boolean = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return $boolean === null ? $query : $query->where($field, $boolean);
    }

    /**
     * A function to search for a specific field in the query.
     *
     * @param  mixed  $query
     * @return mixed
     */
    public function searchWithDirectFields($query, string $field, string $searchText = '')
    {
        if (empty($searchText)) {
            return $query;
        }

        return $query->whereRaw('LOWER('.$field.') LIKE ? ESCAPE ?', [$this->likeNeedle($searchText), '\\']);
    }

    /**
     * Filter the query based on a relation's fields using the whereHas method.
     *
     * @param  object  $query  The query object to filter.
     * @param  string  $whereHasRelation  The name of the relation to check for existence.
     * @param  string  $field  The field on the relation to compare.
     * @param  mixed  $userStatus  The value to compare the field against.
     * @return object The filtered query object.
     */
    public function filterWithWhereHasRelationFields($query, $whereHasRelation, $field, $value)
    {
        if ($value == '' || $value == []) {
            return $query;
        }

        return $query->whereHas($whereHasRelation, function ($query) use ($field, $value) {

            if (is_array($value)) {
                $query->whereIn($field, $value);
            } else {
                $query->where($field, $value);
            }
        });
    }

    /**
     * Filter the query to include only records that have a related record.
     *
     * @param  object  $query  The query object to filter.
     * @param  string  $relation  The name of the relation to check for existence.
     * @return object The filtered query object.
     */
    public function filterHasRelation($query, $relation)
    {
        if ($relation == '' || $relation == []) {
            return $query;
        }

        return $query->has($relation);
    }

    /**
     * Filter the query based on nested relation's fields using the whereHas method.
     *
     * @param  object  $query  The query object to filter.
     * @param  string  $whereHasRelation1  The first relation to check for existence.
     * @param  string  $whereHasRelation2  The second relation to check for existence.
     * @param  string  $field  The field on the relation to compare.
     * @param  mixed  $userStatus  The value to compare the field against.
     * @return object The filtered query object.
     */
    public function filterWithNestedWhereHasRelationFields($query, $whereHasRelation1, $whereHasRelation2, $field, $value)
    {
        if ($value == '' || $value == []) {
            return $query;
        }

        return $query->whereHas($whereHasRelation1, function ($query) use ($whereHasRelation2, $field, $value) {
            $query->whereHas($whereHasRelation2, function ($query) use ($field, $value) {

                if (is_array($value)) {
                    $query->whereIn($field, $value);
                } else {
                    $query->where($field, $value);
                }
            });
        });
    }

    /**
     * Filter the query based on direct date fields
     *
     * @param  object  $query  The query object to filter
     * @param  string  $field  The field on the model to compare
     * @param  string  $value  The value to compare the field against
     * @return object The filtered query object
     */
    public function filterWithDirectDateFields($query, $field, $value = '')
    {
        if (empty($value)) {
            return $query;
        }

        // If multiple dates are provided
        if (is_array($value)) {
            return $query->where(function ($q) use ($field, $value) {
                foreach ($value as $date) {
                    if (! empty($date)) {
                        $q->orWhereDate($field, $date);
                    }
                }
            });
        }

        // Single date
        return $query->whereDate($field, $value);
    }

    /**
     * @param  object  $query  The query object to filter
     * @param  string  $field  The field on the model to compare
     * @param  string  $value  The value to compare the field against
     * @return object The filtered query object
     */
    public function filterWithRelationalDateFields($query, $relation, $field, $value = '')
    {
        if (empty($value)) {
            return $query;
        }

        return $query->whereHas($relation, function ($q) use ($field, $value) {

            // Multiple dates
            if (is_array($value)) {
                $q->where(function ($subQuery) use ($field, $value) {
                    foreach ($value as $date) {
                        if (! empty($date)) {
                            $subQuery->orWhereDate($field, $date);
                        }
                    }
                });
            } else {
                // Single date
                $q->whereDate($field, $value);
            }
        });
    }

    /**
     * Filter the query based on direct date range fields
     *
     * @param  object  $query  The query object to filter
     * @param  string  $field  The field on the model to compare
     * @param  string  $from  The start date of the date range
     * @param  string  $to  The end date of the date range
     * @return object The filtered query object
     */
    public function filterWithDirectDateRange($query, $field, $from = '', $to = '')
    {
        if ($from) {
            $fromDate = convert_to_db_date($from);
            if ($fromDate) {
                $query = $query->whereDate($field, '>=', $fromDate);
            }
        }

        if ($to) {
            $toDate = convert_to_db_date($to);
            if ($toDate) {
                $query = $query->whereDate($field, '<=', $toDate);
            }
        }

        return $query;
    }

    /**
     * Filter the query based on relational date range fields
     *
     * @param  object  $query  The query object to filter
     * @param  string  $relation  The name of the relation to compare
     * @param  string  $field  The field on the related model to compare
     * @param  string  $from  The start date of the date range
     * @param  string  $to  The end date of the date range
     * @return object The filtered query object
     */
    public function filterWithRelationalDateRange($query, $relation, $field, $from = '', $to = '')
    {
        if ($from == '' && $to == '') {
            return $query;
        }

        $query = $query->whereHas($relation, function ($query) use ($field, $from, $to) {
            if ($from) {
                $fromDate = convert_to_db_date($from);
                if ($fromDate) {
                    $query->whereDate($field, '>=', $fromDate);
                }
            }

            if ($to) {
                $toDate = convert_to_db_date($to);
                if ($toDate) {
                    $query->whereDate($field, '<=', $toDate);
                }
            }
        });

        return $query;
    }

    /**
     * Searches for a given search text in multiple fields of the query.
     *
     * @param  object  $query  The query object to search in.
     * @param  array  $fields  An array of fields to search in.
     * @param  string  $searchText  The text to search for.
     * @return object The modified query object.
     */
    public function searchToMultipleFields($query, array $fields, string $searchText)
    {
        if ($searchText) {
            $needle = self::likeNeedle($searchText);

            $query->where(function ($query) use ($needle, $fields) {
                foreach ($fields as $key => $field) {
                    if ($key == 0) {
                        $query->whereRaw('LOWER('.$field.') LIKE ? ESCAPE ?', [$needle, '\\']);
                    } else {
                        $query->orWhereRaw('LOWER('.$field.') LIKE ? ESCAPE ?', [$needle, '\\']);
                    }
                }
            });
        }

        return $query;
    }

    /**
     * Build a case-insensitive LIKE needle that treats %, _ and \ as literals.
     */
    public static function likeNeedle(string $searchText): string
    {
        return '%'.addcslashes(mb_strtolower($searchText), '%_\\').'%';
    }

    /**
     * Searches for a given text in multiple fields of a related model.
     *
     * @param  object  $query  The query object to be modified.
     * @param  string  $relation  The name of the relation to be searched.
     * @param  array  $fields  The fields to be searched.
     * @param  string  $searchText  The text to search for.
     * @return object The modified query object.
     */
    public function searchToMultipleFieldsWithRelation($query, string $relation, array $fields, string $searchText)
    {
        if ($searchText) {
            $needle = self::likeNeedle($searchText);

            $query->whereHas($relation, function ($query) use ($needle, $fields) {
                $query->where(function ($query) use ($needle, $fields) {
                    foreach ($fields as $key => $field) {
                        if ($key == 0) {
                            $query->whereRaw('LOWER('.$field.') LIKE ? ESCAPE ?', [$needle, '\\']);
                        } else {
                            $query->orWhereRaw('LOWER('.$field.') LIKE ? ESCAPE ?', [$needle, '\\']);
                        }
                    }
                });
            });
        }

        return $query;
    }

    /**
     * Filter the query based on a relation's fields using the whereHas method and uses like
     *
     * @param  object  $query  The query object to filter.
     * @param  string  $whereHasRelation  The name of the relation to check for existence.
     * @param  string  $field  The field on the relation to compare.
     * @param  mixed  $userStatus  The value to compare the field against.
     * @return object The filtered query object.
     */
    public function filterWithWhereHasRelationLikeFields($query, $whereHasRelation, $field, $value)
    {
        if ($value == '' || $value == []) {
            return $query;
        }

        $needle = self::likeNeedle((string) $value);

        return $query->whereHas($whereHasRelation, function ($query) use ($field, $needle) {
            $query->whereRaw('LOWER('.$field.') LIKE ? ESCAPE ?', [$needle, '\\']);
        });
    }

    /**
     * Filter assets by age group.
     *
     * @param  mixed  $query  The query object to filter
     * @param  string  $field  The field on the model to compare
     * @param  mixed  $ageGroup  The age group to filter by
     * @return mixed
     */
    public function filterAssetsByAgeGroup(mixed $query, string $field, mixed $ageGroup)
    {
        if (! $ageGroup) {
            return $query;
        }
        $ageGroupArray = explode('_', $ageGroup);
        $dateTo = $this->getDateFromAge($ageGroupArray[0]);
        $dateFrom = $this->getDateFromAge($ageGroupArray[1]);

        return $this->filterWithDirectDateRange($query, $field, $dateFrom, $dateTo);
    }

    /**
     * Get the date based on the provided age.
     *
     * @param  mixed  $age  The age to calculate the date from
     * @return string The calculated date in the specified format, or an empty string if the age is 0
     */
    private function getDateFromAge($age)
    {
        return $age ? Carbon::now()->subYears((int) $age)->format(config('date.formats.read_date_format')) : '';
    }

    /**
     * Filter the query based on the provided age and age unit.
     *
     * @param  mixed  $query  The query object to filter
     * @param  int  $assetAge  The age to filter by
     * @param  string  $ageUnit  The unit of time to filter by (day, month, year)
     * @param  string  $field  The field to filter by (default is 'assets.created_at')
     * @return mixed The filtered query object
     */
    public function applyAgeFilter($query, $assetAge, $ageUnit, $field = 'assets.created_at')
    {
        $date = match ($ageUnit) {
            'day' => Carbon::now()->subDays((int) $assetAge),
            'month' => Carbon::now()->subMonths((int) $assetAge),
            'year' => Carbon::now()->subYears((int) $assetAge),
            default => null,
        };

        return $date ? $query->where($field, '<=', $date) : $query;
    }

    /**
     * Filter the query to include only records where the specified field is null.
     *
     * @param  object  $query  The query object to filter.
     * @param  string  $field  The field to check for null values.
     * @return object The filtered query object.
     */
    public function filterWhereNullOrNotNull($query, $field, $value = 0, $relation = null)
    {
        if (! in_array($value, [0, 1, 'null'], true)) {
            return $query;
        }

        // If relation is specified
        if ($relation) {
            return $query->whereHas($relation, function ($q) use ($field, $value) {
                if ($value == 1) {
                    $q->whereNotNull($field);
                } else {
                    $q->whereNull($field);
                }
            });
        }

        // No relation
        return $value == 1
            ? $query->whereNotNull($field)
            : $query->whereNull($field);
    }

    /**
     * Filter the query to include only records where the specified field is in the given values (using orWhere).
     * If the relation is specified, the query will be filtered using the whereHas method.
     *
     * @param  object  $query  The query object to filter.
     * @param  string  $field  The field to check against the given values.
     * @param  array|string  $values  The values to filter by.
     * @param  string  $relation  The name of the relation to check against, if any.
     * @return object The filtered query object.
     */
    public function filterWithNestedOrWhere($query, $field, $values, $relation = null)
    {
        $values = is_array($values) ? $values : [$values];

        if ($relation) {
            return $query->whereHas($relation, function ($q) use ($field, $values) {
                $q->where(function ($subQ) use ($field, $values) {
                    foreach ($values as $val) {
                        if ($val === 'null') {
                            $subQ->orWhereNull($field)->orWhere($field, '');
                        } else {
                            $subQ->orWhere($field, $val);
                        }
                    }
                });
            });
        }

        return $query->where(function ($q) use ($field, $values) {
            foreach ($values as $val) {
                if ($val === 'null') {
                    $q->orWhereNull($field)->orWhere($field, '');
                } else {
                    $q->orWhere($field, $val);
                }
            }
        });
    }
}
