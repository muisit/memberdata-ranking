<?php

/**
 * MemberData-Ranking Plugin Interface
 *
 * @package             memberdata-ranking
 * @author              Michiel Uitdehaag
 * @copyright           2020 - 2023 Michiel Uitdehaag for muis IT
 * @licenses            GPL-3.0-or-later
 *
 * This file is part of memberdata-ranking.
 *
 * memberdata-ranking is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * memberdata-ranking is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with memberdata-ranking.  If not, see <https://www.gnu.org/licenses/>.
 */

namespace MemberDataRanking\Lib;

use MemberDataRanking\Lib\Services\MatchAssessor;
use MemberData\Models\Sheet;
use MemberData\Models\Member;
use MemberDataRanking\Models\MemberMatch;
use MemberDataRanking\Models\Result;
use MemberDataRanking\Controllers\Base;
use MemberData\Controllers\Base as MemberDataBase;

class Plugin
{
    public static function register($plugin)
    {
        // add a rank type, which will be filled with the member's ranking value
        add_filter('memberdata_attribute_types', function ($config) {
            $config["rank"] = ["label" => "Ranking", "rules" => "readonly", "options" => null];
            return $config;
        }, 600, 1);
      
        add_filter(Display::PACKAGENAME . '_assess_match', function (MemberMatch $matchModel) {
            $eloconfig = Base::getRankConfig();
            if (MatchAssessor::assessMatch($matchModel)) {
                $config = \apply_filters('memberdata_configuration', ['sheet' => $eloconfig->sheet]);
                self::updateMemberRanking($matchModel->results[0]->getLastResult($matchModel->matchtype), $config, $matchModel->matchtype);
                self::updateMemberRanking($matchModel->results[1]->getLastResult($matchModel->matchtype), $config, $matchModel->matchtype);
            }
            MatchAssessor::clearRankOfNonParticipants($matchModel->matchtype);
        }, 500, 1);

        add_filter(Display::PACKAGENAME . '_pre_merge_members', [self::class, 'preMergeMembers'], 500, 1);

        add_filter(Display::PACKAGENAME . '_merge_members', [self::class, 'mergeMembers'], 500, 1);

        add_filter('memberdata_save_configuration', function ($configuration) {
            // if there are 'originalName' entries that differ from the 'name' value and have a rank type,
            // update the matchtype for that name
            $matchModel = new MemberMatch();
            foreach ($configuration as $sheetno => $attributes) {
                $sheet = new Sheet(substr($sheetno, 6));
                $sheet->load();
                if (!$sheet->isNew()) {
                    foreach ($attributes as $attribute) {
                        if ($attribute['type'] == 'rank') {
                            if (isset($attribute['name']) && isset($attribute['originalName']) && $attribute['name'] != $attribute['originalName']) {
                                $matchModel->query()
                                    ->set('matchtype', $attribute['name'])
                                    ->where('matchtype', $attribute['originalName'])
                                    ->whereExists(function ($qb) use ($sheet) {
                                        $model = new Result();
                                        $memberModel = new Member();
                                        return $qb->select('*')->from($model->table)
                                            ->innerJoin($memberModel->tableName(), 'm', 'm.id = ' . $model->tableName() . '.player_id')
                                            ->innerJoin($sheet->tableName(), 's', 's.id = m.sheet_id')
                                            ->where('s.id', $sheet->getKey());
                                    })
                                    ->update();
                            }
                        }
                    }
                }
            }
            return $configuration;
        }, 500, 1);
    }

    public static function preMergeMembers($settings)
    {
        return self::clearMergedRankValues(is_array($settings) ? $settings : []);
    }

    public static function mergeMembers($settings)
    {
        return self::reassessMergedRankValues(is_array($settings) ? $settings : []);
    }

    /**
     * When merging two members: if both rows have a value for the same
     * rank attribute, the values cannot be merged; empty both so the
     * merge form shows no value for those attributes.
     */
    private static function rankAttributeNames($sheetId)
    {
        $retval = [];
        foreach (MemberDataBase::getConfig(intval($sheetId)) as $attribute) {
            if (($attribute['type'] ?? '') == 'rank') {
                $retval[] = $attribute['name'];
            }
        }
        return $retval;
    }

    private static function clearMergedRankValues(array $settings): array
    {
        $rankNames = self::rankAttributeNames($settings['sheet'] ?? 0);
        if (empty($rankNames) || !isset($settings['rows']) || sizeof($settings['rows']) != 2) {
            return $settings;
        }
        $rows = $settings['rows'];
        foreach ($rankNames as $name) {
            $value1 = '' . ($rows[0][$name] ?? '');
            $value2 = '' . ($rows[1][$name] ?? '');
            if ($value1 !== '' && $value2 !== '') {
                $rows[0][$name] = '';
                $rows[1][$name] = '';
            }
        }
        $settings['rows'] = $rows;
        return $settings;
    }

    private static function reassessMergedRankValues(array $settings): array
    {
        $rankNames = self::rankAttributeNames($settings['sheet'] ?? 0);
        if (empty($rankNames) || !isset($settings['rows']) || !isset($settings['result'])) {
            return $settings;
        }
        $rows = $settings['rows'];
        $keepId = intval($settings['result']['ID'] ?? 0);
        if ($keepId <= 0) {
            return $settings;
        }
        $dropId = (intval($rows[0]['ID'] ?? 0) === $keepId)
            ? intval($rows[1]['ID'] ?? 0)
            : intval($rows[0]['ID'] ?? 0);
        if ($dropId <= 0 || $dropId === $keepId) {
            return $settings;
        }

        $resultRow = $settings['result'];
        $resultModel = new Result();
        foreach ($rankNames as $name) {
            $value1 = '' . ($rows[0][$name] ?? '');
            $value2 = '' . ($rows[1][$name] ?? '');
            $retainedIsRow0 = intval($rows[0]['ID'] ?? 0) === $keepId;
            $retainedValue = $retainedIsRow0 ? $value1 : $value2;
            $otherValue = $retainedIsRow0 ? $value2 : $value1;

            // retain the rank value of the surviving member unless only
            // the non-retained row has an entry: copy that value instead
            if ($retainedValue === '' && $otherValue !== '') {
                $resultRow[$name] = $otherValue;
            }

            if ($value1 === '' || $value2 === '') {
                continue;
            }
            // both rows have a result history for this ranking type:
            // move the results of the deleted member to the surviving
            // member and invalidate the later results so they can be
            // recalculated manually at a later point
            $reassignments = $resultModel->select(['id', 'match_id'])
                ->withMatch()
                ->where('player_id', $dropId)
                ->where('mm.matchtype', $name)
                ->get();
            foreach ($reassignments as $row) {
                $matchModel = new MemberMatch($row['match_id'] ?? 0);
                $matchModel->load();
                if ($matchModel->isNew()) {
                    continue;
                }
                $result = new Result($row['id'] ?? 0);
                $result->load();
                if ($result->isNew() || intval($result->player_id) !== $dropId) {
                    continue;
                }
                // point the result at the surviving member
                $result->query()
                    ->set('player_id', $keepId)
                    ->where('id', $result->getKey())
                    ->update();
                // invalidate via the available procedure: mark only the
                // results after this match dirty and propagate to the
                // other matches the member participates in
                $result->player_id = $keepId;
                $result->makeLaterDirty($matchModel);
                $result->makeMatchesDirty();
            }
        }
        $settings['result'] = $resultRow;
        return $settings;
    }

    private static function updateMemberRanking(object $result, array $config, string $type)
    {
        if (!empty($result)) {
            $member = new Member($result->player_id);
            $attributes = [];
            foreach ($config['configuration'] as $attribute) {
                if ($attribute['type'] == 'rank' && $attribute['name'] == $type) {
                    $attributes[$attribute['name']] = $result->rank_end;
                }
            }

            apply_filters('memberdata_save_attributes', [
                'member' => $member,
                'attributes' => $attributes,
                'messages' => [],
                'configuration' => $config
            ]);
        }
    }
}
